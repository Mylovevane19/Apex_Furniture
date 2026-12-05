<?php

namespace Database\Seeders;

use App\Enums\InvoiceType;
use App\Enums\OrderStage;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\Client;
use App\Models\DesignRevision;
use App\Models\Invoice;
use App\Models\Material;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductLine;
use App\Models\StageUpdate;
use App\Models\User;
use App\Models\WorkshopBay;
use App\Support\BlueprintRenderer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Demo data for Apex Custom Furniture & Commercial Interiors Ltd.
 * Dates are relative to "today" so the dashboards always look current.
 * Every demo account uses the password: password
 */
class DatabaseSeeder extends Seeder
{
    private array $users = [];
    private array $clients = [];
    private array $lines = [];
    private array $bays = [];
    private array $materials = [];
    private int $invoiceSeq = 0;
    private int $receiptSeq = 140;

    public function run(): void
    {
        Storage::disk('local')->deleteDirectory('blueprints');

        $this->seedStaff();
        $this->seedClients();
        $this->seedCatalogue();
        $this->seedHistory();
        $this->seedActiveOrders();
    }

    // ------------------------------------------------------------------ people

    private function seedStaff(): void
    {
        $staff = [
            'david' => ['David Vance', 'david@apexatelier.com', Role::Admin, 'Operations Director'],
            'rafael' => ['Rafael Ortiz', 'rafael@apexatelier.com', Role::SalesManager, 'Commercial Sales Manager'],
            'amara' => ['Amara Diallo', 'amara@apexatelier.com', Role::SalesManager, 'Key Accounts Manager'],
            'clara' => ['Clara Lindqvist', 'clara@apexatelier.com', Role::Designer, 'Senior CAD Designer'],
            'jonah' => ['Jonah Pierce', 'jonah@apexatelier.com', Role::Designer, 'Furniture Designer'],
            'samuel' => ['Samuel Okafor', 'samuel@apexatelier.com', Role::Craftsman, 'Lead Craftsman'],
            'miguel' => ['Miguel Alvarez', 'miguel@apexatelier.com', Role::Craftsman, 'Master Joiner'],
            'tia' => ['Tia Chen', 'tia@apexatelier.com', Role::Craftsman, 'Finishing Specialist'],
            'hannah' => ['Hannah Brooks', 'hannah@apexatelier.com', Role::Accountant, 'Senior Accountant'],
        ];

        foreach ($staff as $key => [$name, $email, $role, $title]) {
            $this->users[$key] = User::create([
                'name' => $name, 'email' => $email, 'password' => 'password',
                'role' => $role, 'job_title' => $title, 'phone' => '+1 (312) 555-0'.str_pad((string) (100 + count($this->users)), 3, '0', STR_PAD_LEFT),
                'email_verified_at' => now(),
            ]);
        }

        $this->bays = [
            'A' => WorkshopBay::create(['code' => 'A', 'name' => 'CNC & Milling', 'lead_craftsman_id' => $this->users['samuel']->id, 'daily_capacity_hours' => 24]),
            'B' => WorkshopBay::create(['code' => 'B', 'name' => 'Joinery', 'lead_craftsman_id' => $this->users['miguel']->id, 'daily_capacity_hours' => 24]),
            'C' => WorkshopBay::create(['code' => 'C', 'name' => 'Finishing & Lacquer', 'lead_craftsman_id' => $this->users['tia']->id, 'daily_capacity_hours' => 24]),
        ];
    }

    private function seedClients(): void
    {
        $clients = [
            'meridian' => ['Meridian Legal Group', 'Elena Rostova', 'elena@meridianlegal.com', 'Legal', '220 W Wacker Dr, Chicago, IL'],
            'horizon' => ['Horizon Health Systems', 'Marcus Bennett', 'marcus@horizonhealth.com', 'Healthcare', '1 Horizon Plaza, Evanston, IL'],
            'sterling' => ['Sterling Financial', 'Priya Nair', 'priya@sterlingfinancial.com', 'Financial services', '400 N LaSalle St, Chicago, IL'],
            'northwind' => ['Northwind Architects', 'Owen Hale', 'owen@northwindarch.com', 'Architecture & Interiors', '88 Kinzie St, Chicago, IL'],
            'calder' => ['Calder & Finch Hospitality', 'Sofia Marquez', 'sofia@calderfinch.com', 'Hospitality', '15 E Ohio St, Chicago, IL'],
        ];

        foreach ($clients as $key => [$org, $contact, $email, $industry, $address]) {
            $this->clients[$key] = Client::create([
                'organization' => $org, 'contact_name' => $contact, 'email' => $email,
                'phone' => '+1 (312) 555-0'.(200 + count($this->clients)), 'industry' => $industry, 'address' => $address,
            ]);
        }

        // Portal logins for three corporate clients.
        foreach (['meridian' => 'Head of Facilities', 'horizon' => 'Procurement Lead', 'sterling' => 'Workplace Manager'] as $key => $title) {
            $client = $this->clients[$key];
            User::create([
                'name' => $client->contact_name, 'email' => $client->email, 'password' => 'password',
                'role' => Role::Client, 'client_id' => $client->id, 'job_title' => $title, 'email_verified_at' => now(),
            ]);
        }
    }

    private function seedCatalogue(): void
    {
        foreach ([
            'boardroom' => ['Boardroom Tables', 'fa-table', 12, 16, 14000, 'Executive and boardroom tables with integrated power, cable troughs and solid-timber edges.'],
            'credenza' => ['Reception & Credenzas', 'fa-door-closed', 18, 14, 6500, 'Floating and freestanding credenzas, reception storage and media units.'],
            'panel' => ['Acoustic Wall Paneling', 'fa-layer-group', 9, 10, 9000, 'Slatted timber and felt-backed acoustic panels for lobbies and meeting rooms.'],
            'desk' => ['Reception Desks', 'fa-ruler-combined', 7, 18, 12000, 'Curved and linear reception counters with ADA-height transaction tops.'],
        ] as $key => [$name, $icon, $skus, $days, $price, $desc]) {
            $this->lines[$key] = ProductLine::create([
                'name' => $name, 'icon' => $icon, 'active_skus' => $skus, 'avg_workshop_days' => $days,
                'base_price' => $price, 'description' => $desc,
            ]);
        }

        foreach ([
            'walnut' => ['MAT-WNT-084', 'American Black Walnut 8/4 Kiln-Dried', 'Hardwood', 'bd ft', 620, 150, 18.5],
            'oak' => ['MAT-OAK-044', 'Rift-Cut White Oak 4/4 Veneer Core', 'Hardwood', 'bd ft', 840, 200, 11.2],
            'maple' => ['MAT-MPL-054', 'Hard Maple 5/4 Kiln-Dried', 'Hardwood', 'bd ft', 260, 80, 8.9],
            'birch' => ['SHT-BIR-018', 'Baltic Birch Plywood 18mm (5×5)', 'Sheet Goods', 'sheets', 64, 20, 92],
            'brass' => ['HDW-BRS-012', 'Brushed Brass Inlay Channel 12mm', 'Hardware', 'lin ft', 14, 30, 24],
            'pulls' => ['HDW-BRP-240', 'Brushed Brass Pulls 240mm', 'Hardware', 'pcs', 40, 16, 38],
            'hinges' => ['HDW-BLM-110', 'Blum Clip-Top Soft-Close Hinges', 'Hardware', 'pcs', 140, 40, 6.5],
            'grommet' => ['HDW-GRM-080', 'Power & Data Grommet 80mm (Brass)', 'Hardware', 'pcs', 36, 10, 42],
            'rubio' => ['FIN-RUB-002', 'Rubio Monocoat Oil Plus 2C (Pure)', 'Finishing', 'tins', 4, 6, 64],
            'lacquer' => ['FIN-LAQ-030', 'Satin Matte Catalysed Lacquer', 'Finishing', 'gal', 22, 8, 71],
            'felt' => ['UPH-FLT-012', 'Acoustic PET Felt 12mm Charcoal', 'Upholstery', 'sq ft', 420, 120, 4.6],
        ] as $key => [$sku, $name, $cat, $unit, $onHand, $reorder, $cost]) {
            $this->materials[$key] = Material::create([
                'sku' => $sku, 'name' => $name, 'category' => $cat, 'unit' => $unit,
                'on_hand' => $onHand, 'reorder_level' => $reorder, 'unit_cost' => $cost,
            ]);
        }
    }

    // ------------------------------------------------------------------ history

    /** Delivered and fully-paid orders that build the six-month revenue trend. */
    private function seedHistory(): void
    {
        $titles = [
            ['Walnut Executive Boardroom Table', 'boardroom', 'table'],
            ['Lobby Credenza Suite (3 units)', 'credenza', 'credenza'],
            ['Oak Acoustic Slat Wall — Atrium', 'panel', 'panel'],
            ['Curved Reception Counter', 'desk', 'desk'],
            ['Partner Office Credenzas (6 units)', 'credenza', 'credenza'],
            ['Training Room Tables (10 units)', 'boardroom', 'table'],
        ];
        $clientKeys = array_keys($this->clients);
        // Monthly revenue targets for the trend (5 months back → 1 month back).
        $targets = [5 => 198400, 4 => 214600, 3 => 232100, 2 => 218300, 1 => 240500];
        $ref = 300;
        $i = 0;

        foreach ($targets as $monthsBack => $total) {
            $month = now()->startOfMonth()->subMonthsNoOverflow($monthsBack);
            $shares = [0.34, 0.27, 0.22, 0.17];
            foreach ($shares as $n => $share) {
                $value = round($total * $share, -2);
                if ($n === count($shares) - 1) {
                    $value = $total - collect($shares)->take(3)->sum(fn ($s) => round($total * $s, -2));
                }
                [$title, $line, $kind] = $titles[$i % count($titles)];
                $clientKey = $clientKeys[$i % count($clientKeys)];
                $i++;
                $ref += 2;

                $created = $month->copy()->subDays(20 + $n * 3);
                $delivered = $month->copy()->addDays(18 + $n);
                $order = $this->makeOrder([
                    'reference' => 'APX-'.$created->format('Y').'-'.$ref,
                    'client' => $clientKey, 'line' => $line, 'title' => $title, 'value' => $value,
                    'hours' => (int) round($value / 260), 'qty' => 1, 'stage' => OrderStage::Delivered,
                    'due' => $delivered, 'created' => $created, 'designer' => $n % 2 ? 'jonah' : 'clara',
                    'craftsman' => ['samuel', 'miguel', 'tia'][$n % 3], 'sales' => $n % 2 ? 'amara' : 'rafael',
                    'bay' => ['A', 'B', 'C'][$n % 3], 'start' => $created->copy()->addDays(7), 'end' => $delivered->copy()->subDays(2),
                ]);
                $order->update(['delivered_at' => $delivered]);
                $this->revision($order, 1, $kind, 'Initial shop drawing', $created->copy()->addDays(3), approved: true);
                $this->history($order, OrderStage::Delivered, $created, $delivered);

                // 50% deposit + final balance, both collected inside the month.
                $deposit = $this->invoice($order, InvoiceType::Deposit, $value / 2, $month->copy()->subDays(2), 14);
                $this->pay($deposit, $value / 2, $month->copy()->addDays(2 + $n), PaymentMethod::Ach);
                $final = $this->invoice($order, InvoiceType::Final, $value / 2, $delivered, 10);
                $this->pay($final, $value / 2, min($delivered->copy()->addDays(3), $month->copy()->endOfMonth()), $n % 2 ? PaymentMethod::Wire : PaymentMethod::Check);
            }
        }
    }

    // ------------------------------------------------------------------ current work

    private function seedActiveOrders(): void
    {
        $today = now()->startOfDay();
        $mon = \App\Services\CapacityPlanner::workWeekStart($today);   // next working Monday on weekends
        $this->invoiceSeq = 93; // history used INV-…-001+; the design's 071/089/092 are set explicitly

        // Delivered last month — final balance overdue.
        $o384 = $this->makeOrder([
            'reference' => 'APX-2026-384', 'client' => 'meridian', 'line' => 'credenza', 'title' => 'Executive Credenza — Managing Partner Suite',
            'value' => 6800, 'hours' => 30, 'stage' => OrderStage::Delivered, 'due' => $today->copy()->subDays(48),
            'created' => $today->copy()->subDays(75), 'designer' => 'clara', 'craftsman' => 'miguel', 'sales' => 'rafael',
            'bay' => 'B', 'start' => $today->copy()->subDays(66), 'end' => $today->copy()->subDays(52),
            'specs' => 'Single 84-inch credenza in black walnut with brushed brass pulls and a concealed printer bay.',
        ]);
        $o384->update(['delivered_at' => $today->copy()->subDays(48)]);
        $this->revision($o384, 1, 'credenza', 'Initial shop drawing', $today->copy()->subDays(70), approved: true, dims: [2130, 520, 740]);
        $this->history($o384, OrderStage::Delivered, $today->copy()->subDays(75), $today->copy()->subDays(48));
        $inv071 = $this->invoice($o384, InvoiceType::Final, 6800, $today->copy()->subDays(62), 14, 'INV-2026-071');
        $this->pay($inv071, 6800, $today->copy()->subDays(58), PaymentMethod::Ach, 'ACH-40218');

        $o398 = $this->makeOrder([
            'reference' => 'APX-2026-398', 'client' => 'calder', 'line' => 'desk', 'title' => 'Hotel Concierge Desk',
            'value' => 12600, 'hours' => 54, 'stage' => OrderStage::Delivered, 'due' => $today->copy()->subDays(16),
            'created' => $today->copy()->subDays(52), 'designer' => 'jonah', 'craftsman' => 'miguel', 'sales' => 'amara',
            'bay' => 'B', 'start' => $today->copy()->subDays(40), 'end' => $today->copy()->subDays(19),
            'specs' => 'Curved white oak concierge desk with lacquered transaction top and integrated LED.',
        ]);
        $o398->update(['delivered_at' => $today->copy()->subDays(16)]);
        $this->revision($o398, 1, 'desk', 'Initial shop drawing', $today->copy()->subDays(48), approved: true, dims: [3200, 900, 1080]);
        $this->history($o398, OrderStage::Delivered, $today->copy()->subDays(52), $today->copy()->subDays(16));
        $dep = $this->invoice($o398, InvoiceType::Deposit, 6300, $today->copy()->subDays(50), 14);
        $this->pay($dep, 6300, $today->copy()->subDays(45), PaymentMethod::Wire, 'WIRE-88310');
        $this->invoice($o398, InvoiceType::Final, 6300, $today->copy()->subDays(16), 10); // overdue

        // Ready for delivery — partial balance due.
        $o408 = $this->makeOrder([
            'reference' => 'APX-2026-408', 'client' => 'sterling', 'line' => 'credenza', 'title' => '8x Executive Credenzas',
            'value' => 26900, 'hours' => 120, 'qty' => 8, 'stage' => OrderStage::ReadyForDelivery, 'due' => $today->copy()->addDay(),
            'created' => $today->copy()->subDays(38), 'designer' => 'jonah', 'craftsman' => 'miguel', 'sales' => 'rafael',
            'bay' => 'B', 'start' => $today->copy()->subDays(28), 'end' => $today->copy()->subDays(3),
            'specs' => 'Eight 72-inch executive credenzas in rift white oak, soft-close Blum hardware, satin matte lacquer.',
        ]);
        $this->materials($o408, ['oak' => 260, 'hinges' => 32, 'lacquer' => 6], consumed: true);
        $this->revision($o408, 1, 'credenza', 'Initial shop drawing', $today->copy()->subDays(35), dims: [1830, 500, 760]);
        $this->revision($o408, 2, 'credenza', 'Reduced carcass depth to 500mm for corridor clearance', $today->copy()->subDays(31), approved: true, dims: [1830, 500, 760]);
        $this->history($o408, OrderStage::ReadyForDelivery, $today->copy()->subDays(38), $today->copy()->subDays(1));
        $inv092 = $this->invoice($o408, InvoiceType::Progress, 26900, $today->copy()->subDays(30), 45, 'INV-2026-092', 'Contract billing — 50% on order, balance on delivery');
        $this->pay($inv092, 13450, $today->copy()->subDays(27), PaymentMethod::Ach, 'ACH-41877');

        // The flagship order from the designs.
        $o412 = $this->makeOrder([
            'reference' => 'APX-2026-412', 'client' => 'meridian', 'line' => 'boardroom', 'title' => '12ft Walnut Boardroom Table',
            'value' => 18400, 'hours' => 160, 'stage' => OrderStage::InProduction, 'due' => $today->copy()->addDays(7),
            'created' => $today->copy()->subDays(26), 'designer' => 'clara', 'craftsman' => 'samuel', 'sales' => 'rafael',
            'bay' => 'A', 'start' => $mon->copy()->subDays(10), 'end' => $mon->copy()->addDays(4),
            'specs' => "12ft (3650mm) boardroom table in American black walnut, mortise & tenon base.\nDual brushed brass cable troughs with three power/data grommets on the centre line.\nRubio Monocoat matte finish; seats 14.",
        ]);
        $this->materials($o412, ['walnut' => 140, 'brass' => 12, 'grommet' => 3, 'rubio' => 2], consumed: true);
        $this->revision($o412, 1, 'table', 'Initial shop drawing from client brief', $today->copy()->subDays(22), dims: [3650, 1400, 760]);
        $this->revision($o412, 2, 'table', 'Updated tabletop edge profile to 45° reverse chamfer', $today->copy()->subDays(9), dims: [3650, 1400, 760]);
        $this->revision($o412, 3, 'table', 'Shifted center power grommets 120mm inward per client electrical plan', $today->copy()->subDays(3), approved: true, approver: 'Elena Rostova', dims: [3650, 1400, 760]);
        $this->history($o412, OrderStage::InProduction, $today->copy()->subDays(26), $today->copy()->subDays(2));
        $inv089 = $this->invoice($o412, InvoiceType::Deposit, 9200, $today->copy()->subDays(20), 14, 'INV-2026-089', '50% production deposit');
        $this->pay($inv089, 9200, $today->copy()->subDays(17), PaymentMethod::Ach, 'ACH-41502');

        $o415 = $this->makeOrder([
            'reference' => 'APX-2026-415', 'client' => 'horizon', 'line' => 'desk', 'title' => 'Curved Oak Reception Desk',
            'value' => 14200, 'hours' => 56, 'stage' => OrderStage::DesignApproved, 'due' => $today->copy()->addDays(11),
            'created' => $today->copy()->subDays(14), 'designer' => 'clara', 'craftsman' => 'miguel', 'sales' => 'amara',
            'bay' => 'B', 'start' => $mon->copy(), 'end' => $mon->copy()->addDays(8),
            'specs' => 'Curved rift white oak reception desk, 3.2m radius, ADA-height transaction top in satin lacquer, brass kick plate.',
        ]);
        $this->materials($o415, ['oak' => 180, 'brass' => 8, 'lacquer' => 3]);
        $this->revision($o415, 1, 'desk', 'Initial shop drawing with ADA transaction height', $today->copy()->subDays(6), approved: true, approver: 'Marcus Bennett', dims: [3200, 850, 1070]);
        $this->history($o415, OrderStage::DesignApproved, $today->copy()->subDays(14), $today->copy()->subDays(4));
        $this->invoice($o415, InvoiceType::Deposit, 7100, $today->copy()->subDays(3), 14, null, '50% production deposit');

        $o416 = $this->makeOrder([
            'reference' => 'APX-2026-416', 'client' => 'northwind', 'line' => 'credenza', 'title' => 'Studio Plan Chests (4 units)',
            'value' => 15800, 'hours' => 70, 'qty' => 4, 'stage' => OrderStage::InProduction, 'due' => $today->copy()->addDays(15),
            'created' => $today->copy()->subDays(18), 'designer' => 'jonah', 'craftsman' => 'samuel', 'sales' => 'amara',
            'bay' => 'A', 'start' => $mon->copy()->subDays(4), 'end' => $mon->copy()->addDays(9),
            'specs' => 'Four maple flat-file plan chests, 10 drawers each, full-extension runners, clear matte lacquer.',
        ]);
        $this->materials($o416, ['maple' => 120, 'birch' => 14, 'lacquer' => 4], consumed: true);
        $this->revision($o416, 1, 'credenza', 'Initial shop drawing', $today->copy()->subDays(12), approved: true, approver: 'Owen Hale', dims: [1250, 950, 900]);
        $this->history($o416, OrderStage::InProduction, $today->copy()->subDays(18), $today->copy()->subDays(4));
        $dep416 = $this->invoice($o416, InvoiceType::Deposit, 7900, $today->copy()->subDays(10), 14, null, '50% production deposit');
        $this->pay($dep416, 7900, $today->copy()->subDays(4), PaymentMethod::Wire, 'WIRE-90114');

        $o417 = $this->makeOrder([
            'reference' => 'APX-2026-417', 'client' => 'meridian', 'line' => 'panel', 'title' => 'Boardroom Acoustic Slat Wall',
            'value' => 19600, 'hours' => 156, 'stage' => OrderStage::InProduction, 'due' => $today->copy()->addDays(18),
            'created' => $today->copy()->subDays(16), 'designer' => 'jonah', 'craftsman' => 'tia', 'sales' => 'rafael',
            'bay' => 'C', 'start' => $mon->copy()->subDays(5), 'end' => $mon->copy()->addDays(11),
            'specs' => 'Floor-to-ceiling white oak slats on charcoal acoustic felt, 9.6m run, NRC 0.85 target.',
        ]);
        $this->materials($o417, ['oak' => 210, 'felt' => 320, 'rubio' => 1], consumed: true);
        $this->revision($o417, 1, 'panel', 'Initial elevation and slat spacing', $today->copy()->subDays(11), approved: true, approver: 'Elena Rostova', dims: [9600, 45, 2800]);
        $this->history($o417, OrderStage::InProduction, $today->copy()->subDays(16), $today->copy()->subDays(5));
        $dep417 = $this->invoice($o417, InvoiceType::Deposit, 9800, $today->copy()->subDays(9), 14, null, '50% production deposit');
        $this->pay($dep417, 9800, $today->copy()->subDays(2), PaymentMethod::Ach, 'ACH-42010');

        $o418 = $this->makeOrder([
            'reference' => 'APX-2026-418', 'client' => 'calder', 'line' => 'panel', 'title' => 'Lobby Feature Wall Panels',
            'value' => 22500, 'hours' => 96, 'stage' => OrderStage::QualityCheck, 'due' => $today->copy()->addDays(5),
            'created' => $today->copy()->subDays(24), 'designer' => 'clara', 'craftsman' => 'tia', 'sales' => 'amara',
            'bay' => 'C', 'start' => $mon->copy()->subDays(7), 'end' => $mon->copy()->addDays(2),
            'specs' => 'Walnut-faced acoustic feature wall with routed logo inlay and concealed French-cleat mounting.',
        ]);
        $this->materials($o418, ['walnut' => 90, 'felt' => 60, 'lacquer' => 2], consumed: true);
        $this->revision($o418, 1, 'panel', 'Initial elevation', $today->copy()->subDays(21), dims: [6400, 40, 3000]);
        $this->revision($o418, 2, 'panel', 'Logo inlay enlarged to 1200mm per brand guidelines', $today->copy()->subDays(15), approved: true, approver: 'Sofia Marquez', dims: [6400, 40, 3000]);
        $this->history($o418, OrderStage::QualityCheck, $today->copy()->subDays(24), $today->copy()->subDays(1));
        $dep418 = $this->invoice($o418, InvoiceType::Deposit, 11250, $today->copy()->subDays(18), 14, null, '50% production deposit');
        $this->pay($dep418, 11250, $today->copy()->subDays(4), PaymentMethod::Check, 'CHK-5521');

        $o419 = $this->makeOrder([
            'reference' => 'APX-2026-419', 'client' => 'northwind', 'line' => 'boardroom', 'title' => 'Conference Table & Media Credenza',
            'value' => 31000, 'hours' => 80, 'stage' => OrderStage::DesignPending, 'due' => $today->copy()->addDays(45),
            'created' => $today->copy()->subDays(6), 'designer' => 'jonah', 'craftsman' => 'samuel', 'sales' => 'amara',
            'bay' => 'A', 'start' => $mon->copy()->addWeeks(4), 'end' => $mon->copy()->addWeeks(5)->addDays(4),
            'specs' => '16-seat walnut conference table with matching 3m media credenza; brass channel inlay to match lobby.',
        ]);
        $this->materials($o419, ['walnut' => 180, 'brass' => 10, 'grommet' => 4]);
        $this->revision($o419, 1, 'table', 'Concept layout for client review', $today->copy()->subDays(2), dims: [4800, 1500, 760]);
        $this->history($o419, OrderStage::DesignPending, $today->copy()->subDays(6), $today->copy()->subDays(6));

        $o420 = $this->makeOrder([
            'reference' => 'APX-2026-420', 'client' => 'sterling', 'line' => 'desk', 'title' => 'Branch Reception Counter',
            'value' => 16800, 'hours' => 110, 'stage' => OrderStage::InProduction, 'due' => $today->copy()->addDays(14),
            'created' => $today->copy()->subDays(12), 'designer' => 'jonah', 'craftsman' => 'miguel', 'sales' => 'rafael',
            'bay' => 'B', 'start' => $mon->copy()->subDays(4), 'end' => $mon->copy()->addDays(10),
            'specs' => 'Linear walnut reception counter, 2.8m, with privacy screen and lockable pedestal.',
        ]);
        $this->materials($o420, ['walnut' => 110, 'pulls' => 6, 'hinges' => 8], consumed: true);
        $this->revision($o420, 1, 'desk', 'Initial shop drawing', $today->copy()->subDays(8), approved: true, approver: 'Priya Nair', dims: [2800, 800, 1100]);
        $this->history($o420, OrderStage::InProduction, $today->copy()->subDays(12), $today->copy()->subDays(4));
        $dep420 = $this->invoice($o420, InvoiceType::Deposit, 8400, $today->copy()->subDays(8), 14, null, '50% production deposit');
        $this->pay($dep420, 8400, $today->copy()->subDays(1), PaymentMethod::Ach, 'ACH-42155');

        // Today's intake (drives "Daily sales orders").
        foreach ([
            ['APX-2026-421', 'horizon', 'credenza', '4x Floating Lobby Credenzas', 16800, 36, 4, 'B', 7, 11, 17, ['walnut' => 140, 'pulls' => 12, 'hinges' => 16],
                'Four 72-inch floating lobby credenzas with soft-close Blum hardware, concealed power grommets, and satin matte lacquer.', 'clara', 'miguel'],
            ['APX-2026-422', 'calder', 'boardroom', 'Private Dining Table', 9600, 40, 1, 'A', 14, 18, 24, ['maple' => 60, 'rubio' => 1],
                'Ten-seat hard maple dining table with live-edge detail for the hotel private dining room.', 'jonah', 'samuel'],
        ] as [$ref, $client, $line, $title, $value, $hours, $qty, $bay, $startOffset, $endOffset, $dueOffset, $mats, $specs, $designer, $craftsman]) {
            $order = $this->makeOrder([
                'reference' => $ref, 'client' => $client, 'line' => $line, 'title' => $title, 'value' => $value,
                'hours' => $hours, 'qty' => $qty, 'stage' => OrderStage::DesignPending, 'due' => $today->copy()->addDays($dueOffset),
                'created' => now()->subHours(3), 'designer' => $designer, 'craftsman' => $craftsman, 'sales' => 'rafael',
                'bay' => $bay, 'start' => $mon->copy()->addDays($startOffset), 'end' => $mon->copy()->addDays($endOffset), 'specs' => $specs,
            ]);
            $this->materials($order, $mats);
            $this->history($order, OrderStage::DesignPending, now()->subHours(3), now()->subHours(3));
        }

        // One order was taken yesterday.
        Order::where('reference', 'APX-2026-419')->update(['created_at' => $today->copy()->subDay()->setTime(10, 15)]);
    }

    // ------------------------------------------------------------------ helpers

    private function makeOrder(array $o): Order
    {
        $order = new Order([
            'reference' => $o['reference'],
            'client_id' => $this->clients[$o['client']]->id,
            'product_line_id' => $this->lines[$o['line']]->id,
            'sales_manager_id' => $this->users[$o['sales']]->id,
            'designer_id' => $this->users[$o['designer']]->id,
            'craftsman_id' => $this->users[$o['craftsman']]->id,
            'title' => $o['title'],
            'specifications' => $o['specs'] ?? 'Bespoke commercial commission per approved client brief.',
            'quantity' => $o['qty'] ?? 1,
            'estimated_hours' => $o['hours'],
            'contract_value' => $o['value'],
            'requested_delivery_date' => $o['due'],
            'stage' => $o['stage'],
        ]);
        $order->created_at = $o['created'];
        $order->updated_at = $o['created'];
        $order->save();

        $order->schedule()->create([
            'workshop_bay_id' => $this->bays[$o['bay']]->id,
            'start_date' => $o['start'],
            'end_date' => $o['end'],
            'hours' => $o['hours'],
            'allocated_by' => $this->users[$o['sales']]->id,
        ]);

        return $order;
    }

    private function materials(Order $order, array $lines, bool $consumed = false): void
    {
        foreach ($lines as $key => $qty) {
            $order->materials()->create([
                'material_id' => $this->materials[$key]->id,
                'quantity' => $qty,
                'consumed_at' => $consumed ? $order->created_at->copy()->addDays(7) : null,
            ]);
        }
    }

    private function revision(Order $order, int $rev, string $kind, string $summary, Carbon $at, bool $approved = false, ?string $approver = null, array $dims = [2400, 1000, 760]): void
    {
        [$l, $w, $h] = $dims;
        $path = "blueprints/{$order->reference}/rev-{$rev}.svg";
        Storage::disk('local')->put($path, BlueprintRenderer::render(
            $kind, $order->title, $order->reference, $rev, $l, $w, $h, $order->client->organization, $summary,
        ));

        $joinery = [
            'table' => 'Mortise & Tenon • Rubio Matte',
            'credenza' => 'Dovetailed carcass • Satin lacquer',
            'panel' => 'French-cleat mount • Clear matte',
            'desk' => 'Bent lamination • Satin lacquer',
        ][$kind];
        $hardware = [
            'table' => 'Dual Brass Cable Troughs',
            'credenza' => 'Blum soft-close • 240mm brass pulls',
            'panel' => '12mm acoustic PET felt backing',
            'desk' => 'Brass kick plate • cable management',
        ][$kind];

        $revision = DesignRevision::create([
            'order_id' => $order->id,
            'revision' => $rev,
            'summary' => $summary,
            'dimensions' => number_format($l, 0, '', '').' × '.number_format($w, 0, '', '').' × '.number_format($h, 0, '', '').' mm',
            'joinery_finish' => $joinery,
            'hardware' => $hardware,
            'file_path' => $path,
            'file_name' => "rev-{$rev}.svg",
            'file_mime' => 'image/svg+xml',
            'uploaded_by' => $order->designer_id,
            'approved_by_name' => $approved ? ($approver ?? $order->client->contact_name) : null,
            'approved_at' => $approved ? $at->copy()->addDay() : null,
        ]);
        $revision->created_at = $at;
        $revision->updated_at = $at;
        $revision->save();
    }

    /** Write a plausible stage trail from creation up to $stage. */
    private function history(Order $order, OrderStage $stage, Carbon $from, Carbon $to): void
    {
        $path = array_slice(OrderStage::cases(), 0, array_search($stage, OrderStage::cases(), true) + 1);
        $steps = max(1, count($path) - 1);
        $from = $from->copy()->setTime(9, 20); // working hours, not midnight
        $to = $to->copy()->setTime(16, 45)->max($from);
        $span = max(1, $from->diffInMinutes($to));
        $prev = null;

        foreach ($path as $i => $s) {
            $by = match ($s) {
                OrderStage::DesignPending => $order->sales_manager_id,
                OrderStage::DesignApproved => $order->designer_id,
                OrderStage::Delivered => $order->sales_manager_id,
                default => $order->craftsman_id,
            };
            $update = new StageUpdate([
                'order_id' => $order->id, 'user_id' => $by,
                'from_stage' => $prev, 'to_stage' => $s,
                'note' => $i === 0 ? 'Order created; materials reserved and workshop slot allocated.' : null,
            ]);
            $update->created_at = $update->updated_at = $from->copy()->addMinutes((int) ($span * $i / $steps));
            $update->save();
            $prev = $s;
        }
    }

    private function invoice(Order $order, InvoiceType $type, float $amount, Carbon $issued, int $termsDays, ?string $number = null, ?string $description = null): Invoice
    {
        return Invoice::create([
            'number' => $number ?? 'INV-2026-'.str_pad((string) ++$this->invoiceSeq, 3, '0', STR_PAD_LEFT),
            'order_id' => $order->id,
            'type' => $type,
            'description' => $description,
            'amount' => round($amount, 2),
            'issued_on' => $issued,
            'due_on' => $issued->copy()->addDays($termsDays),
            'issued_by' => $this->users['hannah']->id,
        ]);
    }

    private function pay(Invoice $invoice, float $amount, Carbon $on, PaymentMethod $method, ?string $reference = null): Payment
    {
        return $invoice->payments()->create([
            'receipt_number' => 'RCPT-2026-'.str_pad((string) ++$this->receiptSeq, 4, '0', STR_PAD_LEFT),
            'amount' => round($amount, 2),
            'method' => $method,
            'reference' => $reference ?? strtoupper($method->value).'-'.random_int(10000, 99999),
            'paid_on' => $on,
            'recorded_by' => $this->users['hannah']->id,
        ]);
    }
}
