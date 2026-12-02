<?php

namespace App\Console\Commands;

use App\Models\Central\Customer;
use App\Models\Tenant\Company;
use App\Models\Tenant\Contractor;
use App\Models\Tenant\MedicalHistory;
use App\Models\Tenant\Medicine;
use App\Models\Tenant\MedicineCategory;
use App\Models\Tenant\Patient;
use App\Models\Tenant\Prescription;
use App\Models\Tenant\PrescriptionItem;
use App\Services\Tenant\TenantConnectionManager;
use App\Support\CodeGenerator;
use App\Support\FinancialYear;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SeedDemoPatientsCommand extends Command
{
    protected $signature = 'tenants:seed-demo-patients
                            {tenant? : Tenant code or clinic email}
                            {--months=3 : How many months of patient data to create (1-6)}
                            {--month= : Seed only this calendar month (1-12)}
                            {--year= : Year used with --month (default: current year)}
                            {--batches=1 : How many patient batches to create per month}
                            {--fresh : Remove previously seeded demo patients first}';

    protected $description = 'Seed companies, contractors, medicines and varied patients across recent months for patient modules / reports';

    private const DEMO_TAG = '[demo-seed]';

    /** @var list<string> */
    private const MALE_NAMES = [
        'Rahul Sharma', 'Amit Patel', 'Suresh Yadav', 'Vikram Singh', 'Rohan Mehta',
        'Nikhil Joshi', 'Deepak Verma', 'Sanjay Kulkarni', 'Arjun Nair', 'Imran Shaikh',
        'Pratik Desai', 'Manish Gupta', 'Karan Malhotra', 'Farhan Qureshi', 'Ajay Chauhan',
    ];

    /** @var list<string> */
    private const FEMALE_NAMES = [
        'Priya Sharma', 'Neha Patel', 'Anjali Yadav', 'Kavita Singh', 'Sneha Mehta',
        'Pooja Joshi', 'Ritu Verma', 'Meera Kulkarni', 'Divya Nair', 'Ayesha Shaikh',
        'Komal Desai', 'Shweta Gupta', 'Nisha Malhotra', 'Fatima Qureshi', 'Sunita Chauhan',
    ];

    /** @var list<string> */
    private const CHILD_NAMES = [
        'Aarav Sharma', 'Vihaan Patel', 'Kabir Yadav', 'Ishaan Singh', 'Reyansh Mehta',
        'Advait Joshi', 'Vivaan Verma', 'Atharv Kulkarni', 'Shaurya Nair', 'Ayaan Shaikh',
    ];

    private int $nameCursor = 0;

    public function handle(TenantConnectionManager $connections): int
    {
        $tenantKey = $this->argument('tenant');
        $months = max(1, min(6, (int) $this->option('months')));
        $batches = max(1, min(10, (int) $this->option('batches')));
        $onlyMonth = $this->option('month') !== null ? (int) $this->option('month') : null;
        $onlyYear = (int) ($this->option('year') ?: now()->year);

        $customerQuery = Customer::query()->with('database');

        if ($tenantKey) {
            $customer = $customerQuery
                ->where(function ($q) use ($tenantKey) {
                    $q->where('tenant_code', $tenantKey)
                        ->orWhere('email', $tenantKey)
                        ->orWhere('username', $tenantKey);
                })
                ->first();
        } else {
            $customer = $customerQuery
                ->whereHas('database', fn ($q) => $q->where('status', 'ready'))
                ->orderBy('id')
                ->first();
        }

        if (! $customer) {
            $this->error($tenantKey
                ? "Tenant not found: {$tenantKey}"
                : 'No ready tenant found. Create a clinic first or pass tenant code/email.');
            $this->line('Optional demo clinic: php tools/seed_demo_customer.php');

            return self::FAILURE;
        }

        if (! $customer->database || $customer->database->status !== 'ready') {
            $this->error('Tenant database is not ready for '.$customer->clinic_name);

            return self::FAILURE;
        }

        if ($onlyMonth !== null && ($onlyMonth < 1 || $onlyMonth > 12)) {
            $this->error('--month must be between 1 and 12.');

            return self::FAILURE;
        }

        try {
            $connections->connect($customer);
            FinancialYear::forget();

            $scopeLabel = $onlyMonth
                ? Carbon::create($onlyYear, $onlyMonth, 1)->format('F Y')." × {$batches} batch(es)"
                : "last {$months} month(s) × {$batches} batch(es)";

            $this->info(sprintf(
                'Seeding demo patients for %s (%s) — %s',
                $customer->clinic_name,
                $customer->tenant_code,
                $scopeLabel
            ));

            if ($this->option('fresh')) {
                $removed = $this->clearPreviousDemoData();
                $this->warn("Removed {$removed} previously seeded demo patient(s).");
            }

            [$companies, $contractors] = $this->ensureCompaniesAndContractors();
            $medicines = $this->ensureMedicines();

            $created = 0;
            $monthLabels = [];
            $targets = [];

            if ($onlyMonth) {
                $targets[] = Carbon::create($onlyYear, $onlyMonth, 1)->startOfMonth();
            } else {
                for ($offset = $months - 1; $offset >= 0; $offset--) {
                    $targets[] = now()->copy()->startOfMonth()->subMonths($offset);
                }
            }

            foreach ($targets as $monthStart) {
                $monthLabels[] = $monthStart->format('F Y');
                for ($batch = 1; $batch <= $batches; $batch++) {
                    $created += $this->seedMonth(
                        $monthStart,
                        $companies,
                        $contractors,
                        $medicines,
                        $batch
                    );
                }
            }

            $this->newLine();
            $this->info("Created {$created} patient(s) across: ".implode(', ', $monthLabels));
            $this->line('Modules covered: patients (local / company / contractor + family), medical histories, prescriptions, companies, contractors, medicines.');
            $this->line('Open Monthly Reports and switch months to see the data.');

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } finally {
            FinancialYear::forget();
            $connections->disconnect();
        }
    }

    protected function clearPreviousDemoData(): int
    {
        $patients = Patient::withoutGlobalScope('financial_year')
            ->where('notes', 'like', '%'.self::DEMO_TAG.'%')
            ->get();

        $count = $patients->count();

        DB::connection('tenant')->transaction(function () use ($patients) {
            foreach ($patients as $patient) {
                PrescriptionItem::query()
                    ->whereIn('prescription_id', Prescription::withoutGlobalScope('financial_year')
                        ->where('patient_id', $patient->id)
                        ->pluck('id'))
                    ->delete();

                Prescription::withoutGlobalScope('financial_year')
                    ->where('patient_id', $patient->id)
                    ->delete();

                MedicalHistory::withoutGlobalScope('financial_year')
                    ->where('patient_id', $patient->id)
                    ->delete();

                $patient->delete();
            }
        });

        return $count;
    }

    /**
     * @return array{0: array<int, Company>, 1: array<int, Contractor>}
     */
    protected function ensureCompaniesAndContractors(): array
    {
        $companyA = Company::query()->firstOrCreate(
            ['name' => 'Acme Industrial Ltd'],
            ['address' => 'Plot 12, MIDC, Pune', 'remark' => self::DEMO_TAG.' company', 'status' => 'active']
        );
        $companyB = Company::query()->firstOrCreate(
            ['name' => 'Horizon Logistics'],
            ['address' => 'Sector 21, Navi Mumbai', 'remark' => self::DEMO_TAG.' company', 'status' => 'active']
        );

        $contractorA = Contractor::query()->firstOrCreate(
            ['name' => 'Shree Labour Contractors'],
            [
                'contractor_code' => CodeGenerator::uniqueFourDigit(Contractor::class),
                'mobile' => '9876501001',
                'email' => 'shree.labour@demo.test',
                'address' => 'Pune',
                'status' => 'active',
                'remarks' => self::DEMO_TAG,
            ]
        );
        $contractorB = Contractor::query()->firstOrCreate(
            ['name' => 'Reliable Workforce'],
            [
                'contractor_code' => CodeGenerator::uniqueFourDigit(Contractor::class),
                'mobile' => '9876501002',
                'email' => 'reliable.workforce@demo.test',
                'address' => 'Mumbai',
                'status' => 'active',
                'remarks' => self::DEMO_TAG,
            ]
        );

        $companyA->contractors()->syncWithoutDetaching([$contractorA->id, $contractorB->id]);
        $companyB->contractors()->syncWithoutDetaching([$contractorA->id]);

        return [
            [$companyA, $companyB],
            [$contractorA, $contractorB],
        ];
    }

    /**
     * @return array<int, Medicine>
     */
    protected function ensureMedicines(): array
    {
        $category = MedicineCategory::query()->firstOrCreate(['name' => 'General']);

        $defs = [
            ['name' => 'Paracetamol 500mg', 'price' => 20, 'unit' => 'tablet'],
            ['name' => 'Amoxicillin 250mg', 'price' => 45, 'unit' => 'capsule'],
            ['name' => 'Cetrizine 10mg', 'price' => 15, 'unit' => 'tablet'],
        ];

        $medicines = [];
        foreach ($defs as $def) {
            $medicines[] = Medicine::query()->firstOrCreate(
                ['name' => $def['name']],
                [
                    'medicine_category_id' => $category->id,
                    'composition' => $def['name'],
                    'manufacturer' => 'Demo Pharma',
                    'unit' => $def['unit'],
                    'stock' => 500,
                    'price' => $def['price'],
                    'status' => 'active',
                ]
            );
        }

        return $medicines;
    }

    /**
     * @param  array<int, Company>  $companies
     * @param  array<int, Contractor>  $contractors
     * @param  array<int, Medicine>  $medicines
     */
    protected function seedMonth(
        Carbon $monthStart,
        array $companies,
        array $contractors,
        array $medicines,
        int $batch = 1
    ): int {
        $fy = FinancialYear::startYearForDate($monthStart);
        $batchTag = $batch > 1 ? ' B'.$batch : '';
        $label = $monthStart->format('M Y').$batchTag;
        $dayShift = ($batch - 1) * 2;
        $created = 0;

        $this->line("→ {$label}");

        $headName = $this->nextName('male');
        $wifeName = $this->familyNameFor($headName, 'female');
        $childName = $this->familyNameFor($headName, 'child');

        // Local patients
        $localPaid = $this->createPatient([
            'name' => $this->nextName('male'),
            'gender' => 'male',
            'mobile' => $this->demoMobile(),
            'address' => 'Andheri West, Mumbai',
            'charges' => 350 + ($batch * 25),
            'payment_status' => 'paid',
            'payment_type' => 'cash',
            'registration_date' => $this->dayInMonth($monthStart, 3 + $dayShift),
            'notes' => self::DEMO_TAG." local paid {$label}",
            'financial_year' => $fy,
        ]);
        $created++;

        $localOnline = $this->createPatient([
            'name' => $this->nextName('female'),
            'gender' => 'female',
            'mobile' => $this->demoMobile(),
            'address' => 'Borivali East, Mumbai',
            'charges' => 500 + ($batch * 40),
            'payment_status' => 'paid',
            'payment_type' => 'online',
            'registration_date' => $this->dayInMonth($monthStart, 8 + $dayShift),
            'notes' => self::DEMO_TAG." local online {$label}",
            'financial_year' => $fy,
        ]);
        $created++;

        // Company-only patient
        $companyPatient = $this->createPatient([
            'name' => $this->nextName('male'),
            'gender' => 'male',
            'mobile' => $this->demoMobile(),
            'company_id' => $companies[0]->id,
            'charges' => 800 + ($batch * 50),
            'payment_status' => 'unpaid',
            'payment_type' => null,
            'registration_date' => $this->dayInMonth($monthStart, 12 + $dayShift),
            'notes' => self::DEMO_TAG." company {$label}",
            'financial_year' => $fy,
        ]);
        $created++;

        // Company + contractor family
        $head = $this->createPatient([
            'name' => $headName,
            'gender' => 'male',
            'mobile' => $this->demoMobile(),
            'company_id' => $companies[1]->id,
            'contractor_id' => $contractors[0]->id,
            'charges' => 1200 + ($batch * 75),
            'payment_status' => 'unpaid',
            'payment_type' => null,
            'registration_date' => $this->dayInMonth($monthStart, 15 + $dayShift),
            'notes' => self::DEMO_TAG." family head {$label}",
            'financial_year' => $fy,
        ]);
        $created++;

        $wife = $this->createPatient([
            'name' => $wifeName,
            'gender' => 'female',
            'mobile' => $this->demoMobile(),
            'company_id' => $companies[1]->id,
            'contractor_id' => $contractors[0]->id,
            'parent_patient_id' => $head->id,
            'family_relation' => 'wife',
            'charges' => 600 + ($batch * 20),
            'payment_status' => 'paid',
            'payment_type' => 'cash',
            'registration_date' => $this->dayInMonth($monthStart, 16 + $dayShift),
            'notes' => self::DEMO_TAG." family wife {$label}",
            'financial_year' => $fy,
        ]);
        $created++;

        $child = $this->createPatient([
            'name' => $childName,
            'gender' => 'child',
            'mobile' => $head->mobile,
            'company_id' => $companies[1]->id,
            'contractor_id' => $contractors[0]->id,
            'parent_patient_id' => $head->id,
            'family_relation' => 'son',
            'charges' => 400 + ($batch * 15),
            'payment_status' => 'unpaid',
            'payment_type' => null,
            'registration_date' => $this->dayInMonth($monthStart, 17 + $dayShift),
            'notes' => self::DEMO_TAG." family child {$label}",
            'financial_year' => $fy,
        ]);
        $created++;

        // Unpaid local for pending amount variety
        $localUnpaid = $this->createPatient([
            'name' => $this->nextName('female'),
            'gender' => 'female',
            'mobile' => $this->demoMobile(),
            'address' => 'Thane West',
            'charges' => 750 + ($batch * 30),
            'payment_status' => 'unpaid',
            'payment_type' => null,
            'registration_date' => $this->dayInMonth($monthStart, 22 + $dayShift),
            'notes' => self::DEMO_TAG." local unpaid {$label}",
            'financial_year' => $fy,
        ]);
        $created++;

        // Extra company + contractor patient for denser monthly reports
        $contractorStaff = $this->createPatient([
            'name' => $this->nextName('male'),
            'gender' => 'male',
            'mobile' => $this->demoMobile(),
            'company_id' => $companies[0]->id,
            'contractor_id' => $contractors[1]->id ?? $contractors[0]->id,
            'charges' => 950 + ($batch * 35),
            'payment_status' => $batch % 2 === 0 ? 'paid' : 'unpaid',
            'payment_type' => $batch % 2 === 0 ? 'online' : null,
            'registration_date' => $this->dayInMonth($monthStart, 25 + min($dayShift, 3)),
            'notes' => self::DEMO_TAG." contractor worker {$label}",
            'financial_year' => $fy,
        ]);
        $created++;

        $all = [$localPaid, $localOnline, $companyPatient, $head, $wife, $child, $localUnpaid, $contractorStaff];

        foreach ($all as $index => $patient) {
            $visitDate = Carbon::parse($patient->registration_date)->addDays(min(2, 28 - (int) Carbon::parse($patient->registration_date)->day));
            $this->createHistory($patient, $visitDate, $fy, $index);
            if ($index % 2 === 0) {
                $this->createPrescription($patient, $visitDate, $fy, $medicines);
            }
        }

        return $created;
    }

    /**
     * @param  array<string, mixed>  $attrs
     */
    protected function createPatient(array $attrs): Patient
    {
        $registrationDate = Carbon::parse($attrs['registration_date'])->startOfDay();
        $fy = (int) ($attrs['financial_year'] ?? FinancialYear::startYearForDate($registrationDate));

        $patient = new Patient;
        $patient->forceFill([
            'patient_code' => 'DEMO'.strtoupper(Str::random(8)),
            'name' => $attrs['name'],
            'gender' => $attrs['gender'] ?? 'male',
            'date_of_birth' => $attrs['date_of_birth'] ?? $registrationDate->copy()->subYears(random_int(18, 45))->toDateString(),
            'mobile' => $attrs['mobile'] ?? null,
            'email' => $attrs['email'] ?? null,
            'address' => $attrs['address'] ?? null,
            'blood_group' => ['A+', 'B+', 'O+', 'AB+'][array_rand(['A+', 'B+', 'O+', 'AB+'])],
            'company_id' => $attrs['company_id'] ?? null,
            'contractor_id' => $attrs['contractor_id'] ?? null,
            'charges' => $attrs['charges'] ?? 0,
            'payment_status' => $attrs['payment_status'] ?? 'unpaid',
            'payment_type' => $attrs['payment_type'] ?? null,
            'registration_date' => $registrationDate->toDateString(),
            'parent_patient_id' => $attrs['parent_patient_id'] ?? null,
            'family_relation' => $attrs['family_relation'] ?? null,
            'status' => 'active',
            'notes' => $attrs['notes'] ?? self::DEMO_TAG,
            'financial_year' => $fy,
            'created_at' => $registrationDate,
            'updated_at' => $registrationDate,
        ]);
        $patient->save();

        return $patient;
    }

    protected function createHistory(Patient $patient, Carbon $visitDate, int $fy, int $index): void
    {
        $diagnoses = [
            'Seasonal allergy',
            'Viral fever',
            'Hypertension follow-up',
            'General checkup',
            'Cough and cold',
            'Body ache',
            'Gastric issue',
        ];

        $history = new MedicalHistory;
        $history->forceFill([
            'patient_id' => $patient->id,
            'visit_date' => $visitDate->toDateString(),
            'diagnosis' => $diagnoses[$index % count($diagnoses)],
            'treatment_details' => 'Demo treatment plan '.self::DEMO_TAG,
            'allergies' => $patient->allergies,
            'notes' => self::DEMO_TAG,
            'financial_year' => $fy,
            'created_at' => $visitDate,
            'updated_at' => $visitDate,
        ]);
        $history->save();
    }

    /**
     * @param  array<int, Medicine>  $medicines
     */
    protected function createPrescription(Patient $patient, Carbon $date, int $fy, array $medicines): void
    {
        $prescription = new Prescription;
        $prescription->forceFill([
            'prescription_no' => 'RXDEMO'.strtoupper(Str::random(8)),
            'patient_id' => $patient->id,
            'prescribed_date' => $date->toDateString(),
            'diagnosis' => 'Demo prescription '.self::DEMO_TAG,
            'instructions' => 'Take after food. Drink water.',
            'financial_year' => $fy,
            'created_at' => $date,
            'updated_at' => $date,
        ]);
        $prescription->save();

        $pick = array_slice($medicines, 0, min(2, count($medicines)));
        foreach ($pick as $medicine) {
            PrescriptionItem::query()->create([
                'prescription_id' => $prescription->id,
                'medicine_id' => $medicine->id,
                'dosage' => '1 tablet',
                'frequency' => 'Twice daily',
                'duration' => '5 days',
                'instructions' => 'After meals',
            ]);
        }
    }

    protected function dayInMonth(Carbon $monthStart, int $day): string
    {
        $day = min($day, $monthStart->daysInMonth);

        return $monthStart->copy()->day($day)->toDateString();
    }

    protected function demoMobile(): string
    {
        return '9'.str_pad((string) random_int(0, 999999999), 9, '0', STR_PAD_LEFT);
    }

    protected function nextName(string $type): string
    {
        $pool = match ($type) {
            'female' => self::FEMALE_NAMES,
            'child' => self::CHILD_NAMES,
            default => self::MALE_NAMES,
        };

        $name = $pool[$this->nameCursor % count($pool)];
        $this->nameCursor++;

        // Keep uniqueness across many batches without looking like placeholder labels.
        $suffixRound = intdiv($this->nameCursor - 1, count($pool));
        if ($suffixRound > 0) {
            return $name.' '.chr(64 + min($suffixRound, 26));
        }

        return $name;
    }

    protected function familyNameFor(string $headName, string $type): string
    {
        $parts = preg_split('/\s+/', trim($headName)) ?: [];
        $surname = count($parts) > 1 ? (string) end($parts) : 'Sharma';

        if ($type === 'female') {
            $first = ['Priya', 'Neha', 'Anjali', 'Kavita', 'Sneha', 'Pooja', 'Ritu', 'Meera'][$this->nameCursor % 8];
            $this->nameCursor++;

            return $first.' '.$surname;
        }

        $first = ['Aarav', 'Vihaan', 'Kabir', 'Ishaan', 'Reyansh', 'Advait', 'Vivaan', 'Atharv'][$this->nameCursor % 8];
        $this->nameCursor++;

        return $first.' '.$surname;
    }
}
