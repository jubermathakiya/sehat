<?php

namespace App\Services\Tenant\Medicine;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use thiagoalessio\TesseractOCR\TesseractOCR;

class BillExtractionService
{
    public function __construct(
        protected MedicineBillTextParser $parser,
    ) {}
    /**
     * @return array{
     *   supplier: array<string, mixed>,
     *   invoice: array<string, mixed>,
     *   items: list<array<string, mixed>>,
     *   meta: array<string, mixed>
     * }
     */
    public function extract(UploadedFile $file): array
    {
        $openAiError = null;
        $apiKey = config('services.openai.api_key') ?: env('OPENAI_API_KEY');

        $fromOpenAi = null;
        if ($apiKey) {
            $fromOpenAi = $this->extractWithOpenAi($file, $apiKey, $openAiError);
        } else {
            $openAiError = 'OCR AI is not configured.';
        }

        $openAiItemsOk = $fromOpenAi !== null
            && count($fromOpenAi['items'] ?? []) > 0
            && $this->itemsMatchBill($fromOpenAi);

        if ($openAiItemsOk) {
            return $fromOpenAi;
        }

        $local = $this->extractWithTesseract($file);
        if ($local !== null && (count($local['items'] ?? []) > 0 || filled($local['supplier']['name'] ?? null))) {
            if ($fromOpenAi !== null && $this->scoreOcrPass($fromOpenAi) > $this->scoreOcrPass($local)) {
                return $fromOpenAi;
            }

            if ($fromOpenAi !== null) {
                $local = $this->fillBlankHeader($local, $fromOpenAi);
                $local['meta']['message'] = 'Product rows were re-read from the bill because the first extraction mixed names and amounts. Please check each line before saving.';
            } elseif ($this->isQuotaError($openAiError)) {
                $local['meta']['message'] = 'OpenAI has no credits left, so this bill was read with local OCR. Please verify the details before saving.';
            }

            return $local;
        }

        if ($fromOpenAi !== null && count($fromOpenAi['items'] ?? []) > 0) {
            return $fromOpenAi;
        }

        $empty = $this->emptyPayload();
        $empty['meta']['engine'] = 'manual';
        $empty['meta']['message'] = $this->isQuotaError($openAiError)
            ? 'OpenAI account has no credits remaining. Add credits in the OpenAI billing settings, or enter the bill details manually.'
            : ($openAiError ?: 'Automatic extraction failed. Please enter the bill details manually.');

        return $empty;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function extractWithOpenAi(UploadedFile $file, string $apiKey, ?string &$error): ?array
    {
        try {
            $mime = $file->getMimeType() ?: $file->getClientMimeType();
            $base64 = base64_encode((string) file_get_contents($file->getRealPath()));
            $dataUrl = 'data:'.$mime.';base64,'.$base64;

            $response = Http::withToken($apiKey)
                ->timeout(90)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => config('services.openai.vision_model', env('OPENAI_VISION_MODEL', 'gpt-4o-mini')),
                    'temperature' => 0,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'You extract structured data from Indian medicine purchase invoices. Return only valid JSON matching the schema.',
                        ],
                        [
                            'role' => 'user',
                            'content' => [
                                ['type' => 'text', 'text' => $this->prompt()],
                                ['type' => 'image_url', 'image_url' => ['url' => $dataUrl]],
                            ],
                        ],
                    ],
                ]);

            if (! $response->successful()) {
                Log::warning('Medicine bill OCR failed', [
                    'status' => $response->status(),
                    'body' => Str::limit($response->body(), 500),
                ]);
                $error = (string) data_get($response->json(), 'error.message', 'Automatic extraction failed.');

                return null;
            }

            $content = data_get($response->json(), 'choices.0.message.content', '{}');
            $decoded = json_decode($content, true);
            if (! is_array($decoded)) {
                $error = 'Could not parse extracted bill data.';

                return null;
            }

            return $this->normalizePayload($decoded, 'openai');
        } catch (\Throwable $e) {
            Log::error('Medicine bill OCR exception', ['error' => $e->getMessage()]);
            $error = $e->getMessage();

            return null;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function extractWithTesseract(UploadedFile $file): ?array
    {
        $binary = $this->resolveTesseractPath();
        $imagePath = $file->getRealPath();
        $mime = $file->getMimeType() ?: $file->getClientMimeType();

        if (! $binary || ! $imagePath || ! is_file($imagePath) || $mime === 'application/pdf') {
            return null;
        }

        $passes = [];
        foreach ([6, 4] as $psm) {
            try {
                $ocr = new TesseractOCR($imagePath);
                $text = trim((string) $ocr->executable($binary)
                    ->lang(config('ocr.language', 'eng'))
                    ->psm($psm)
                    ->oem((int) config('ocr.oem', 3))
                    ->timeout((int) config('ocr.timeout', 120))
                    ->run());

                if ($text !== '') {
                    $passes[] = $this->parser->parse($text);
                }
            } catch (\Throwable $e) {
                Log::warning('Tesseract pass failed', ['psm' => $psm, 'error' => $e->getMessage()]);
            }
        }

        if ($passes === []) {
            return null;
        }

        $best = $this->bestOcrPass($passes);

        return $this->normalizePayload($best, 'tesseract');
    }

    /**
     * Use the OCR pass whose line amounts agree with qty × rate.
     * Mixing rows from several passes was attaching one product's amount to another.
     *
     * @param  list<array<string, mixed>>  $passes
     * @return array<string, mixed>
     */
    protected function bestOcrPass(array $passes): array
    {
        $best = $passes[0];
        $bestScore = $this->scoreOcrPass($best);

        foreach (array_slice($passes, 1) as $pass) {
            $score = $this->scoreOcrPass($pass);
            if ($score > $bestScore) {
                $best = $pass;
                $bestScore = $score;
            }
        }

        foreach ($passes as $pass) {
            if ($pass === $best) {
                continue;
            }
            foreach (['name', 'address', 'mobile', 'gst_number', 'drug_license_number', 'email'] as $field) {
                if (blank($best['supplier'][$field] ?? null) && filled($pass['supplier'][$field] ?? null)) {
                    $best['supplier'][$field] = $pass['supplier'][$field];
                }
            }
            foreach (['invoice_number', 'invoice_date', 'customer_name', 'invoice_type'] as $field) {
                if (blank($best['invoice'][$field] ?? null) && filled($pass['invoice'][$field] ?? null)) {
                    $best['invoice'][$field] = $pass['invoice'][$field];
                }
            }
        }

        return $best;
    }

    /**
     * @param  array<string, mixed>  $pass
     */
    protected function scoreOcrPass(array $pass): int
    {
        $score = count($pass['items'] ?? []) * 100;
        $sum = 0.0;

        foreach ($pass['items'] ?? [] as $item) {
            $qty = (float) ($item['quantity'] ?? 0);
            $rate = (float) ($item['purchase_rate'] ?? 0);
            $disc = (float) ($item['discount_percent'] ?? 0);
            $amount = (float) ($item['line_amount'] ?? 0);
            $sum += $amount;
            if ($qty > 0 && $rate > 0 && $amount > 0) {
                $expected = $qty * $rate * (1 - ($disc / 100));
                $plain = $qty * $rate;
                $ratio = abs($expected - $amount) / max($amount, 1);
                $plainRatio = abs($plain - $amount) / max($amount, 1);
                $score += ($ratio < 0.08 || $plainRatio < 0.08) ? 25 : -40;
            }
        }

        $subtotal = (float) ($pass['invoice']['subtotal'] ?? 0);
        if ($subtotal > 0 && $sum > 0) {
            $ratio = abs($sum - $subtotal) / $subtotal;
            $score += $ratio <= 0.01 ? 200 : ($ratio <= 0.03 ? 40 : -120);
        }

        return $score;
    }

    /**
     * A line table is usable only when each amount agrees with qty × rate
     * and the rows add up to the printed subtotal.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function itemsMatchBill(array $payload): bool
    {
        $items = $payload['items'] ?? [];
        if ($items === []) {
            return false;
        }

        $sum = 0.0;
        foreach ($items as $item) {
            $qty = (float) ($item['quantity'] ?? 0);
            $rate = (float) ($item['purchase_rate'] ?? 0);
            $disc = (float) ($item['discount_percent'] ?? 0);
            $amount = (float) ($item['line_amount'] ?? 0);
            $sum += $amount;

            if ($qty <= 0 || $rate <= 0 || $amount <= 0) {
                return false;
            }

            $expected = $qty * $rate * (1 - ($disc / 100));
            $plain = $qty * $rate;
            $ratio = abs($expected - $amount) / max($amount, 1);
            $plainRatio = abs($plain - $amount) / max($amount, 1);
            if ($ratio > 0.08 && $plainRatio > 0.08) {
                return false;
            }
        }

        $subtotal = (float) ($payload['invoice']['subtotal'] ?? 0);
        if ($subtotal > 0 && abs($sum - $subtotal) / $subtotal > 0.02) {
            return false;
        }

        return true;
    }

    /**
     * Keep a stronger header from the first read when the line items come from the second.
     *
     * @param  array<string, mixed>  $chosen
     * @param  array<string, mixed>  $fallback
     * @return array<string, mixed>
     */
    protected function fillBlankHeader(array $chosen, array $fallback): array
    {
        foreach (['name', 'address', 'mobile', 'gst_number', 'drug_license_number', 'email', 'contact_person'] as $field) {
            if (blank($chosen['supplier'][$field] ?? null) && filled($fallback['supplier'][$field] ?? null)) {
                $chosen['supplier'][$field] = $fallback['supplier'][$field];
            }
        }

        foreach (['invoice_number', 'invoice_date', 'invoice_type', 'customer_name', 'payment_terms'] as $field) {
            if (blank($chosen['invoice'][$field] ?? null) && filled($fallback['invoice'][$field] ?? null)) {
                $chosen['invoice'][$field] = $fallback['invoice'][$field];
            }
        }

        return $chosen;
    }

    /**
     * Some reads put the GST total into the discount field and only one of CGST/SGST into gst_amount.
     *
     * @param  array<string, mixed>  $invoice
     * @return array<string, mixed>
     */
    protected function repairInvoiceTotals(array $invoice): array
    {
        $subtotal = (float) ($invoice['subtotal'] ?? 0);
        $discount = (float) ($invoice['total_discount'] ?? 0);
        $gst = (float) ($invoice['gst_amount'] ?? 0);
        $cgst = (float) ($invoice['cgst'] ?? 0);
        $sgst = (float) ($invoice['sgst'] ?? 0);
        $roundOff = (float) ($invoice['round_off'] ?? 0);
        $grand = (float) ($invoice['grand_total'] ?? 0);
        $components = round($cgst + $sgst, 2);

        if ($grand > 0 && $subtotal > 0 && $components > 0) {
            $asRead = round($subtotal - $discount + $gst + $roundOff, 2);
            $gstIsDiscount = round($subtotal + $components + $roundOff, 2);

            if (abs($asRead - $grand) > 1 && abs($gstIsDiscount - $grand) <= 1 && abs($discount - $components) < 0.5) {
                $invoice['gst_amount'] = $components;
                $invoice['total_discount'] = 0;
                $gst = $components;
                $discount = 0;
            }
        }

        if ($grand > 0 && $subtotal > 0 && abs($roundOff) < 0.001) {
            $gap = round($grand - ($subtotal - $discount + $gst), 2);
            if ($gap !== 0.0 && abs($gap) <= 1) {
                $invoice['round_off'] = $gap;
            }
        }

        return $invoice;
    }

    protected function resolveTesseractPath(): ?string
    {
        $candidates = array_filter([
            config('ocr.tesseract_path'),
            'C:/Program Files/Tesseract-OCR/tesseract.exe',
            'C:/Program Files (x86)/Tesseract-OCR/tesseract.exe',
            '/usr/bin/tesseract',
            '/usr/local/bin/tesseract',
        ]);

        foreach ($candidates as $path) {
            if (is_string($path) && is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    protected function isQuotaError(?string $message): bool
    {
        if ($message === null || $message === '') {
            return false;
        }

        $message = strtolower($message);

        return str_contains($message, 'credit') || str_contains($message, 'quota') || str_contains($message, 'billing');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{
     *   supplier: array<string, mixed>,
     *   invoice: array<string, mixed>,
     *   items: list<array<string, mixed>>,
     *   meta: array<string, mixed>
     * }
     */
    public function normalizePayload(array $data, string $engine = 'manual'): array
    {
        $supplier = $data['supplier'] ?? [];
        $invoice = $data['invoice'] ?? [];
        $items = $data['items'] ?? [];

        $normalizedItems = [];
        foreach ((array) $items as $index => $item) {
            if (! is_array($item)) {
                continue;
            }
            $name = trim((string) ($item['medicine_name'] ?? $item['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $normalizedItems[] = [
                'serial_number' => (int) ($item['serial_number'] ?? $item['sr'] ?? ($index + 1)),
                'medicine_name' => $name,
                'hsn_code' => $this->nullableString($item['hsn_code'] ?? $item['hsn'] ?? null),
                'pack_size' => $this->nullableString($item['pack_size'] ?? $item['pack'] ?? null),
                'manufacturer' => $this->nullableString($item['manufacturer'] ?? $item['mfg'] ?? null),
                'mrp' => $this->money($item['mrp'] ?? null),
                'batch_number' => $this->nullableString($item['batch_number'] ?? $item['batch'] ?? null),
                'expiry_date' => $this->parseDate($item['expiry_date'] ?? $item['expiry'] ?? null),
                'quantity' => (int) ($item['quantity'] ?? $item['qty'] ?? 0),
                'free_quantity' => (int) ($item['free_quantity'] ?? $item['free'] ?? 0),
                'purchase_rate' => $this->money($item['purchase_rate'] ?? $item['rate'] ?? 0),
                'discount_percent' => $this->money($item['discount_percent'] ?? $item['discount'] ?? 0),
                'gst_percent' => $this->money($item['gst_percent'] ?? $item['gst'] ?? 0),
                'line_amount' => $this->money($item['line_amount'] ?? $item['amount'] ?? null),
                'confidence' => isset($item['confidence']) ? (int) $item['confidence'] : null,
            ];
        }

        foreach ($normalizedItems as &$row) {
            if ($row['line_amount'] === null || (int) $row['line_amount'] === 0) {
                $base = $row['quantity'] * $row['purchase_rate'];
                $discount = $base * ($row['discount_percent'] / 100);
                $row['line_amount'] = round($base - $discount, 2);
            }

            // The amount column is the net line. A discount that still leaves
            // qty × rate equal to that amount was usually the GST % copied across.
            $plain = $row['quantity'] * $row['purchase_rate'];
            if ($row['line_amount'] > 0 && $plain > 0 && abs($plain - $row['line_amount']) <= max(0.05, $row['line_amount'] * 0.01)) {
                $row['discount_percent'] = 0;
            }
        }
        unset($row);

        $lowConfidence = [];
        foreach ($normalizedItems as $row) {
            if (($row['confidence'] ?? 100) < 70 || blank($row['batch_number']) || blank($row['expiry_date'])) {
                $lowConfidence[] = $row['medicine_name'];
            }
        }

        $invoiceData = [
            'invoice_number' => $this->nullableString($invoice['invoice_number'] ?? $invoice['bill_number'] ?? null),
            'invoice_date' => $this->parseDate($invoice['invoice_date'] ?? $invoice['bill_date'] ?? null),
            'invoice_type' => $this->nullableString($invoice['invoice_type'] ?? 'tax_invoice') ?: 'tax_invoice',
            'customer_name' => $this->nullableString($invoice['customer_name'] ?? null),
            'subtotal' => $this->money($invoice['subtotal'] ?? 0),
            'total_discount' => $this->money($invoice['total_discount'] ?? $invoice['discount'] ?? 0),
            'gst_amount' => $this->money($invoice['gst_amount'] ?? $invoice['gst'] ?? 0),
            'cgst' => $this->money($invoice['cgst'] ?? 0),
            'sgst' => $this->money($invoice['sgst'] ?? 0),
            'round_off' => $this->money($invoice['round_off'] ?? 0),
            'grand_total' => $this->money($invoice['grand_total'] ?? $invoice['total'] ?? 0),
            'payment_terms' => $this->nullableString($invoice['payment_terms'] ?? null),
        ];
        $lineSum = round(array_sum(array_map(fn (array $row) => (float) ($row['line_amount'] ?? 0), $normalizedItems)), 2);
        if ($lineSum > 0 && (float) ($invoiceData['subtotal'] ?? 0) <= 0) {
            $invoiceData['subtotal'] = $lineSum;
        }

        return [
            'supplier' => [
                'name' => $this->nullableString($supplier['name'] ?? $supplier['agency_name'] ?? null),
                'address' => $this->nullableString($supplier['address'] ?? null),
                'mobile' => $this->nullableString($supplier['mobile'] ?? $supplier['phone'] ?? null),
                'gst_number' => $this->nullableString($supplier['gst_number'] ?? $supplier['gstin'] ?? null),
                'drug_license_number' => $this->nullableString($supplier['drug_license_number'] ?? $supplier['drug_license'] ?? null),
                'email' => $this->nullableString($supplier['email'] ?? null),
                'contact_person' => $this->nullableString($supplier['contact_person'] ?? null),
            ],
            'items' => $normalizedItems,
            'invoice' => $this->repairInvoiceTotals($invoiceData),
            'meta' => [
                'engine' => $engine,
                'message' => $data['meta']['message'] ?? 'Review extracted values carefully before saving.',
                'low_confidence_fields' => $lowConfidence,
                'item_count' => count($normalizedItems),
            ],
        ];
    }

    /**
     * @return array{
     *   supplier: array<string, mixed>,
     *   invoice: array<string, mixed>,
     *   items: list<array<string, mixed>>,
     *   meta: array<string, mixed>
     * }
     */
    public function emptyPayload(): array
    {
        return [
            'supplier' => [
                'name' => null,
                'address' => null,
                'mobile' => null,
                'gst_number' => null,
                'drug_license_number' => null,
                'email' => null,
                'contact_person' => null,
            ],
            'invoice' => [
                'invoice_number' => null,
                'invoice_date' => null,
                'invoice_type' => 'tax_invoice',
                'customer_name' => null,
                'subtotal' => 0,
                'total_discount' => 0,
                'gst_amount' => 0,
                'cgst' => 0,
                'sgst' => 0,
                'round_off' => 0,
                'grand_total' => 0,
                'payment_terms' => null,
            ],
            'items' => [],
            'meta' => [
                'engine' => 'manual',
                'message' => null,
                'low_confidence_fields' => [],
                'item_count' => 0,
            ],
        ];
    }

    protected function prompt(): string
    {
        return <<<'PROMPT'
Extract all fields from this medicine purchase bill / tax invoice into JSON with keys:
{
  "supplier": {"name","address","mobile","gst_number","drug_license_number","email","contact_person"},
  "invoice": {"invoice_number","invoice_date","invoice_type","customer_name","subtotal","total_discount","gst_amount","cgst","sgst","round_off","grand_total","payment_terms"},
  "items": [
    {"serial_number","medicine_name","hsn_code","pack_size","manufacturer","mrp","batch_number","expiry_date","quantity","free_quantity","purchase_rate","discount_percent","gst_percent","line_amount","confidence"}
  ]
}
Rules:
- Dates as YYYY-MM-DD when possible. Expiry like 06/29 becomes 2029-06-01 if day unknown.
- Numbers without currency symbols or commas.
- confidence is 0-100 for each item.
- Include every medicine row. Use null for missing values.
- Read each product row from left to right and keep every number on that same row. Do not copy a rate, batch, MRP, or amount onto the next product.
- medicine_name is only the Product Name cell. purchase_rate is the Rate column, not MRP.
- discount_percent is the Disc column. Use 0 when Disc is 0. Do not copy GST% into discount_percent.
- gst_percent is the GST% column. line_amount is the Amount column.
- When Disc is 0, line_amount must equal quantity × purchase_rate.
PROMPT;
    }

    protected function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    protected function money(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_string($value)) {
            $value = str_replace([',', '₹', 'Rs.', 'Rs', ' '], '', $value);
        }

        if (! is_numeric($value)) {
            return null;
        }

        return (int) round((float) $value);
    }

    protected function parseDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $value = trim((string) $value);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }

        // MM/YY or MM/YYYY expiry style
        if (preg_match('/^(\d{1,2})[\/\-](\d{2}|\d{4})$/', $value, $m)) {
            $month = str_pad($m[1], 2, '0', STR_PAD_LEFT);
            $year = strlen($m[2]) === 2 ? '20'.$m[2] : $m[2];

            return sprintf('%s-%s-01', $year, $month);
        }

        // DD/MM/YYYY
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{2}|\d{4})$/', $value, $m)) {
            $day = str_pad($m[1], 2, '0', STR_PAD_LEFT);
            $month = str_pad($m[2], 2, '0', STR_PAD_LEFT);
            $year = strlen($m[3]) === 2 ? '20'.$m[3] : $m[3];

            return sprintf('%s-%s-%s', $year, $month, $day);
        }

        try {
            return \Carbon\Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
