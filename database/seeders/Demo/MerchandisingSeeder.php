<?php

namespace Database\Seeders\Demo;

use App\Models\Agent;
use App\Models\Brand;
use App\Models\Buyer;
use App\Models\Costing;
use App\Models\Item;
use App\Models\Operation;
use App\Models\Order;
use App\Models\Sample;
use App\Models\Season;
use App\Models\Style;
use App\Models\Supplier;
use App\Models\TnaTask;
use App\Models\TnaTemplate;
use App\Services\MerchandisingService as MS;
use Illuminate\Support\Facades\Storage;

/** Buyers, styles with operation bulletins, store items, suppliers and 3 running orders with costing, BOM, TNA and samples. */
class MerchandisingSeeder
{
    protected int $cid;

    protected function make(string $cls, array $attrs)
    {
        return $cls::withoutGlobalScopes()->create($attrs + ['company_id' => $this->cid]);
    }

    public function runFor(int $cid): void
    {
        $this->cid = $cid;
        $buyers = [
            $this->make(Buyer::class, ['name' => 'Nordic Wear AB', 'code' => 'NWA', 'country' => 'Sweden', 'contact_person' => 'Erik L.', 'email' => 'buying@nordicwear.example']),
            $this->make(Buyer::class, ['name' => 'UrbanFit GmbH', 'code' => 'UFG', 'country' => 'Germany', 'contact_person' => 'Anna K.', 'email' => 'sourcing@urbanfit.example']),
            $this->make(Buyer::class, ['name' => 'Maple Kids Inc.', 'code' => 'MKI', 'country' => 'Canada', 'contact_person' => 'J. Roy', 'email' => 'po@maplekids.example']),
        ];
        $brands = array_map(fn ($b, $n) => $this->make(Brand::class, ['buyer_id' => $b->id, 'name' => $n]), $buyers, ['NW Basics', 'UrbanFit Active', 'Maple Mini']);
        $season = $this->make(Season::class, ['name' => 'Spring-Summer', 'code' => 'SS27', 'year' => 2027]);
        $agent = $this->make(Agent::class, ['name' => 'Dhaka Sourcing Ltd', 'code' => 'DSL', 'country' => 'Bangladesh', 'commission_pct' => 1.5]);

        // store items and suppliers
        $items = [];
        foreach ([
            ['fabric', 'Single jersey 160 GSM cotton', 'FB-SJ160', 'kg', 500], ['fabric', 'CVC pique 220 GSM', 'FB-PQ220', 'kg', 400],
            ['fabric', 'Fleece 280 GSM', 'FB-FL280', 'kg', 300], ['fabric', 'Rib 1x1', 'FB-RIB', 'kg', 100],
            ['trims', 'Sewing thread 40/2', 'TR-THR', 'cone', 200], ['trims', 'Main label', 'TR-MLB', 'pcs', 5000], ['trims', 'Care label', 'TR-CLB', 'pcs', 5000],
            ['trims', 'Hang tag', 'TR-HTG', 'pcs', 5000], ['trims', 'Poly bag', 'TR-PLB', 'pcs', 5000], ['trims', 'Button 18L', 'TR-BTN', 'gross', 50],
            ['trims', 'Carton 5 ply', 'TR-CTN', 'pcs', 300], ['trims', 'Zipper 20 cm', 'TR-ZIP', 'pcs', 1000],
            ['general', 'Machine oil', 'GN-OIL', 'ltr', 20], ['general', 'Needle DBx1', 'GN-NDL', 'pcs', 500],
        ] as [$cat, $name, $code, $uom, $re]) {
            $items[$name] = $this->make(Item::class, ['category' => $cat, 'name' => $name, 'code' => $code, 'uom' => $uom, 'reorder_level' => $re]);
        }
        foreach ([['Ananta Textiles', 'fabric'], ['Square Knit Fabrics', 'fabric'], ['Bengal Trims & Accessories', 'trims'], ['Rahman Packaging', 'trims'], ['Gazipur Machinery Parts', 'general']] as $i => [$n, $t]) {
            $this->make(Supplier::class, ['name' => $n, 'code' => 'SUP'.($i + 1), 'type' => $t, 'phone' => '01711'.str_pad((string) (100000 + $i * 7311), 6, '0'), 'address' => 'Gazipur, Bangladesh']);
        }

        $template = TnaTemplate::withoutGlobalScopes()->where('company_id', $cid)->first();
        $defs = [
            ['NW-TS-2701', 'Men\'s crew neck T-shirt', 'T-shirt', 'Single jersey 160 GSM cotton', 9.5, 0, '#2f6f8f', 3.30, ['Navy' => 1, 'White' => 1.2, 'Heather grey' => 0.8], ['S', 'M', 'L', 'XL', 'XXL'], 30, 120],
            ['UF-PL-2702', 'Ladies polo shirt', 'Polo', 'CVC pique 220 GSM', 16.8, 1, '#b4534b', 5.10, ['Coral' => 1, 'Black' => 1], ['XS', 'S', 'M', 'L', 'XL'], -10, 75],
            ['MK-HD-2703', 'Kids zip hoodie', 'Hoodie', 'Fleece 280 GSM', 22.0, 2, '#5b7f3a', 7.10, ['Olive' => 1, 'Mustard' => 1, 'Navy' => 1], ['2Y', '4Y', '6Y', '8Y'], -40, 55],
        ];
        $opsDef = [
            'T-shirt' => [['Shoulder join', 'Overlock', 0.35], ['Neck rib attach', 'Overlock', 0.45], ['Neck top stitch', 'Flatlock', 0.5], ['Back tape', 'Single needle', 0.55], ['Sleeve attach', 'Overlock', 0.9], ['Side seam', 'Overlock', 1.1], ['Sleeve hem', 'Flatlock', 0.7], ['Bottom hem', 'Flatlock', 0.6], ['Label attach', 'Single needle', 0.4], ['Trimming & check', 'Manual', 0.6]],
            'Polo' => [['Placket make', 'Single needle', 1.6], ['Placket attach', 'Single needle', 1.9], ['Shoulder join', 'Overlock', 0.4], ['Collar attach', 'Overlock', 1.2], ['Collar top stitch', 'Single needle', 1.1], ['Sleeve attach', 'Overlock', 1.0], ['Side seam with vent', 'Overlock', 1.6], ['Sleeve hem', 'Flatlock', 0.8], ['Bottom hem', 'Flatlock', 0.7], ['Button hole', 'Button hole', 0.9], ['Button attach', 'Button sew', 0.8], ['Label & check', 'Manual', 0.9]],
            'Hoodie' => [['Hood make', 'Overlock', 1.8], ['Pocket attach', 'Single needle', 2.2], ['Zipper attach', 'Single needle', 2.6], ['Shoulder join', 'Overlock', 0.6], ['Hood attach', 'Overlock', 1.5], ['Sleeve attach', 'Overlock', 1.4], ['Side seam', 'Overlock', 1.8], ['Cuff attach', 'Overlock', 1.6], ['Waistband attach', 'Overlock', 1.6], ['Top stitch', 'Flatlock', 2.0], ['Label & check', 'Manual', 1.0], ['Thread trimming', 'Manual', 1.0]],
        ];
        $samples = [['proto', 'approved', -60, -50], ['fit', 'approved', -40, -33], ['size_set', 'approved', -20, -15], ['pp', 'sent', -6, null]];
        foreach ($defs as $k => [$styleNo, $desc, $type, $fabric, $smv, $bi, $color, $fob, $colors, $sizes, $orderOffset, $shipDays]) {
            $style = $this->make(Style::class, [
                'buyer_id' => $buyers[$bi]->id, 'brand_id' => $brands[$bi]->id, 'season_id' => $season->id, 'agent_id' => $k === 1 ? $agent->id : null,
                'style_no' => $styleNo, 'description' => $desc, 'product_type' => $type, 'fabric_details' => $fabric, 'smv' => $smv, 'image' => $this->image($styleNo, $type, $color),
            ]);
            // operation bulletin: rate = SMV × Tk per standard minute (editable)
            foreach ($opsDef[$type] as [$op, $machine, $opSmv]) {
                $this->make(Operation::class, ['style_id' => $style->id, 'name' => $op, 'machine' => $machine, 'smv' => $opSmv, 'rate' => round($opSmv * 1.15, 4)]);
            }
            $orderDate = today()->addDays($orderOffset);
            $order = $this->make(Order::class, [
                'style_id' => $style->id, 'buyer_id' => $buyers[$bi]->id, 'po_no' => 'PO-'.(27001 + $k * 17), 'order_date' => $orderDate->toDateString(),
                'shipment_date' => $orderDate->copy()->addDays($shipDays)->toDateString(), 'fob' => $fob, 'currency' => 'USD',
                'status' => $k === 0 ? 'confirmed' : 'in_production', 'tna_template_id' => $template?->id, 'remarks' => 'Demo order',
            ]);
            $total = 0;
            $sizeW = [0.7, 1, 1.2, 1.0, 0.6, 0.5];
            foreach ($colors as $c => $cw) {
                foreach ($sizes as $si => $s) {
                    $q = (int) round(600 * $cw * $sizeW[$si] / 10) * 10;
                    $order->breakdowns()->create(['color' => $c, 'size' => $s, 'quantity' => $q]);
                    $total += $q;
                }
            }
            $order->update(['quantity' => $total]);

            $fabricCons = ['T-shirt' => 3.2, 'Polo' => 4.0, 'Hoodie' => 6.5][$type];
            $fabricRate = ['T-shirt' => 5.6, 'Polo' => 6.6, 'Hoodie' => 6.4][$type];
            $c = new Costing(['company_id' => $cid, 'order_id' => $order->id, 'fabrics' => [
                ['description' => $fabric, 'uom' => 'kg', 'consumption' => $fabricCons, 'wastage' => 6, 'rate' => $fabricRate],
                ['description' => 'Rib 1x1', 'uom' => 'kg', 'consumption' => 0.15, 'wastage' => 5, 'rate' => 5.2],
            ], 'trims' => array_values(array_filter([
                ['description' => 'Sewing thread 40/2', 'uom' => 'cone', 'consumption' => 0.35, 'wastage' => 3, 'rate' => 1.1],
                ['description' => 'Main label', 'uom' => 'pcs', 'consumption' => 12, 'wastage' => 2, 'rate' => 0.03],
                ['description' => 'Care label', 'uom' => 'pcs', 'consumption' => 12, 'wastage' => 2, 'rate' => 0.02],
                ['description' => 'Hang tag', 'uom' => 'pcs', 'consumption' => 12, 'wastage' => 2, 'rate' => 0.04],
                ['description' => 'Poly bag', 'uom' => 'pcs', 'consumption' => 12, 'wastage' => 2, 'rate' => 0.025],
                ['description' => 'Carton 5 ply', 'uom' => 'pcs', 'consumption' => 0.25, 'wastage' => 1, 'rate' => 1.4],
                $type === 'Polo' ? ['description' => 'Button 18L', 'uom' => 'gross', 'consumption' => 0.25, 'wastage' => 3, 'rate' => 1.6] : null,
                $type === 'Hoodie' ? ['description' => 'Zipper 20 cm', 'uom' => 'pcs', 'consumption' => 12, 'wastage' => 2, 'rate' => 0.22] : null,
            ])), 'cm_per_dozen' => round($smv * 12 * 0.07, 2), 'wash_per_dozen' => $type === 'Hoodie' ? 1.2 : 0.8, 'print_per_dozen' => $type === 'T-shirt' ? 1.5 : 0,
                'embroidery_per_dozen' => $type === 'Polo' ? 1.8 : 0, 'others_per_dozen' => 0.4, 'commercial_pct' => 2, 'commission_pct' => $k === 1 ? 1.5 : 0, 'status' => 'approved']);
            $t = MS::totals($c, $order);
            $c->fill(['total_cost_per_dozen' => $t['total_cost_per_dozen'], 'fob_per_dozen' => $t['fob_per_dozen'], 'profit_per_dozen' => $t['profit_per_dozen'], 'profit_pct' => $t['profit_pct']])->save();
            MS::generateBom($order->fresh());
            MS::generateTna($order->fresh());
            // tasks already past their date are mostly done; a few are late for the demo
            foreach (TnaTask::where('order_id', $order->id)->where('planned_date', '<', today()->toDateString())->get() as $i => $task) {
                if ($i % 5 !== 3) {
                    $task->update(['actual_date' => $task->planned_date->copy()->addDays($i % 4 === 0 ? 2 : 0)->toDateString(), 'status' => 'done']);
                }
            }
            foreach ($samples as [$sType, $sStatus, $sent, $fb]) {
                if ($orderDate->copy()->addDays($sent)->lte(today()) || $k > 0) {
                    $this->make(Sample::class, ['style_id' => $style->id, 'order_id' => $order->id, 'type' => $sType, 'status' => $k === 0 && $sType !== 'proto' ? 'in_progress' : $sStatus,
                        'sent_date' => today()->addDays($sent + $k * 3)->toDateString(), 'feedback_date' => $fb ? today()->addDays($fb + $k * 3)->toDateString() : null,
                        'comments' => $sStatus === 'approved' ? 'Approved with minor comments on measurement.' : null]);
                }
            }
        }
    }

    /** Simple SVG garment picture so the demo has style images without any download. */
    protected function image(string $no, string $type, string $color): string
    {
        $body = match ($type) {
            'Hoodie' => '<path d="M70 40 Q100 5 130 40 L170 60 L190 120 L160 130 L155 95 L155 190 L45 190 L45 95 L40 130 L10 120 L30 60 Z" fill="'.$color.'"/><path d="M100 45 L100 190" stroke="#ddd" stroke-width="3"/><rect x="65" y="140" width="70" height="30" rx="6" fill="#0002"/>',
            'Polo' => '<path d="M70 30 L85 25 L100 40 L115 25 L130 30 L170 50 L190 100 L160 110 L155 85 L155 190 L45 190 L45 85 L40 110 L10 100 L30 50 Z" fill="'.$color.'"/><path d="M85 25 L100 40 L115 25 L110 20 L90 20 Z" fill="#fff"/><line x1="100" y1="40" x2="100" y2="75" stroke="#fff" stroke-width="3"/><circle cx="100" cy="52" r="2.5" fill="#fff"/><circle cx="100" cy="64" r="2.5" fill="#fff"/>',
            default => '<path d="M70 30 Q100 50 130 30 L170 50 L190 100 L160 110 L155 85 L155 190 L45 190 L45 85 L40 110 L10 100 L30 50 Z" fill="'.$color.'"/>',
        };
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 210"><rect width="200" height="210" fill="#f6f3ea"/>'.$body.'<text x="100" y="205" font-size="11" text-anchor="middle" fill="#555" font-family="sans-serif">'.$no.'</text></svg>';
        $path = 'styles/'.strtolower($no).'.svg';
        Storage::disk('public')->put($path, $svg);

        return $path;
    }
}
