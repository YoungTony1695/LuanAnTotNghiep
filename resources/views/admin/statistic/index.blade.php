@extends('admin.layout.master')

@section('title', 'Statistics')

@section('body')
    @php
        $bestSellers = isset($bestSellers) ? $bestSellers : collect();
        $from = isset($from) ? $from : now()->subDays(60)->startOfDay();
        $to   = isset($to)   ? $to   : now()->endOfDay();
        $limit = isset($limit) ? (int)$limit : 5;
    @endphp

    <div class="details">
        <div class="recentOrders">
            <div class="cardHeader">
                <h2>Sales Statistics</h2>
            </div>
            <div>
                <canvas id="chartSales"></canvas>
            </div>
        </div>

        <div class="recentOrders">
            <div class="cardHeader">
                <h2>Order Statistics</h2>
            </div>
            <div class="text-center">
                <canvas style="padding: 20px" id="pieChart"></canvas>
                <div id="orderKpis" class="text-center" style="margin-top:10px;"></div>
            </div>
        </div>
    </div>

    <div class="details details3">
        {{-- REVENUE WIDGET (3 TAB) --}}
        <div class="recentOrders">
            <div class="cardHeader" style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
                <h2 style="margin:0;">Revenue</h2>
                <div>
                    <input type="month" id="revFrom" class="form-control form-control-sm d-inline-block" style="width:140px;">
                    <input type="month" id="revTo"   class="form-control form-control-sm d-inline-block" style="width:140px;">
                    <button id="revReload" type="button" class="btn btn-sm btn-primary ms-1">Apply</button>
                </div>
            </div>

            <div style="margin-top:10px;">
                {{-- 👉 Chuyển thành nhóm nút Bootstrap giống Apply --}}
                <div id="revTabs" class="btn-group btn-group-sm" role="group" aria-label="Revenue tabs" style="gap:8px;">
                    <button type="button" class="rev-tab btn btn-sm btn-primary" data-target="#revTrend">Trend</button>
                    <button type="button" class="rev-tab btn btn-sm btn-outline-primary" data-target="#revPay">Payment mix</button>
                    <button type="button" class="rev-tab btn btn-sm btn-outline-primary" data-target="#revCoupon">Coupon impact</button>
                </div>

                <div class="tab-content" style="margin-top:10px;">
                    <div id="revTrend"  class="tab-pane active">
                        <canvas id="chartRevTrend" height="95"></canvas>
                    </div>

                    {{-- Khung cố định cho Payment mix để biểu đồ nhỏ gọn --}}
                    <div id="revPay" class="tab-pane" style="display:none;">
                        <div style="max-width:420px;height:260px;margin:10px auto;">
                            <canvas id="chartRevPay"></canvas>
                        </div>
                    </div>

                    <div id="revCoupon" class="tab-pane" style="display:none;">
                        <canvas id="chartRevCoupon" height="95"></canvas>
                    </div>
                </div>
            </div>
        </div>

        {{-- SUMMARY: Top sản phẩm bán chạy --}}
        <div class="recentOrders">
            <div class="cardHeader" style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
                <h2>Summary</h2>
                <small class="text-muted">
                    Top {{ $limit }} Best Sellers | {{ $from->format('d/m/Y') }} – {{ $to->format('d/m/Y') }}
                </small>
            </div>

            <div class="top-list" style="padding:12px 0;">
                @if($bestSellers->isEmpty())
                    <div class="text-muted" style="padding:12px;">Chưa có dữ liệu trong khoảng thời gian này.</div>
                @else
                    <ul style="list-style:none;margin:0;padding:0;">
                        @foreach($bestSellers as $i => $p)
                            <li style="display:flex;align-items:center;gap:12px;padding:10px 12px;border-top:1px solid #eee;">
                                <div style="width:40px;height:40px;overflow:hidden;border-radius:6px;flex:0 0 40px;background:#f6f6f6;">
                                    <img src="{{ asset($p->image_1 ?? 'customer/assets/img/product.png') }}"
                                         alt="{{ $p->product_label ?? 'Product' }}"
                                         style="width:100%;height:100%;object-fit:cover;">
                                </div>
                                <div style="flex:1 1 auto;min-width:0;">
                                    <div style="font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                        #{{ $i+1 }} — {{ $p->product_label ?? 'No name' }}
                                        @if(!empty($p->sku))
                                            <span class="text-muted">({{ $p->sku }})</span>
                                        @endif
                                    </div>
                                    <div class="text-muted" style="font-size:12px;margin-top:2px;">
                                        Sold: <strong>{{ number_format($p->total_qty) }}</strong>
                                        &nbsp;|&nbsp;
                                        Revenue: <strong>${{ number_format($p->total_revenue, 2) }}</strong>
                                    </div>
                                </div>
                                <a href="{{ url('/admin/product/'.$p->id) }}"
                                   style="padding:6px 10px;border:1px solid #ddd;border-radius:8px;text-decoration:none;font-size:12px;white-space:nowrap;">
                                    Detail
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>

    <script src="admin/assets/js/chart.umd.min.js"></script>
    <script>
        // ===== Sales bar chart =====
        const dataSales = {!! json_encode($barCharData['orders']) !!};
        const dates     = {!! json_encode($barCharData['date']) !!};
        createBarChar(document.querySelector('#chartSales'), dates, 'Orders', dataSales);

        function createBarChar(query, label, labelName, data){
            new Chart(query, {
                type: 'bar',
                data: { labels: label, datasets: [{ label: labelName, data, borderWidth: 1 }] },
                options: { scales: { y: { beginAtZero: true } } }
            });
        }

        // ===== Doughnut chart + KPI =====
        (function () {
          const labels = ['Pending','In Progress','Delivered','Return','Cancel'];
          const raw = {!! json_encode($pieChartData) !!};

          function normalizeCounts(raw) {
            if (raw && typeof raw === 'object' && !Array.isArray(raw)) {
              return [ raw[0]||0, raw[1]||0, raw[2]||0, raw[3]||0, raw[4]||0 ];
            }
            if (Array.isArray(raw)) {
              const a = raw.slice(0,5);
              while (a.length < 5) a.push(0);
              return a;
            }
            return [0,0,0,0,0];
          }

          const counts = normalizeCounts(raw);
          const total  = counts.reduce((a,b)=>a+b,0);

          const [pending,inProgress,delivered,returned,cancel] = counts;
          const pct = v => total ? (v/total*100) : 0;

          const pendingPct = pct(pending);
          const inProgressPct = pct(inProgress);
          const deliveredPct = pct(delivered);
          const cancelPct = pct(cancel);
          const returnPct = pct(returned);

          const centerText = {
            id: 'centerText',
            afterDraw(chart) {
              const {ctx} = chart;
              const m = chart.getDatasetMeta(0);
              if (!m || !m.data || !m.data[0]) return;
              const {x,y} = m.data[0];
              ctx.save();
              ctx.textAlign = 'center';
              ctx.font = 'bold 22px sans-serif';
              ctx.fillStyle = '#222';
              ctx.fillText(deliveredPct.toFixed(0)+'%', x, y-4);
              ctx.font = '12px sans-serif';
              ctx.fillStyle = '#666';
              ctx.fillText('Delivered', x, y+14);
              ctx.restore();
            }
          };

          new Chart(document.querySelector('#pieChart'), {
            type: 'doughnut',
            data: { labels, datasets: [{ data: counts, backgroundColor: [
              'rgb(255,205,86)','rgb(75,192,192)','rgb(54,162,235)','rgba(255,99,132)','rgb(201,203,207)'
            ] }]},
            options: {
              cutout: '65%',
              plugins: {
                legend: { position: 'top', labels: { usePointStyle:true } },
                tooltip: { callbacks: { label: (ctx) => {
                  const value = ctx.parsed; const p = total ? (value/total*100) : 0;
                  return `${ctx.label}: ${value} (${p.toFixed(1)}%)`;
                }}}
              }
            },
            plugins: [centerText]
          });

          const kpis = `
            <div style="display:flex;gap:16px;flex-wrap:wrap;justify-content:center;">
              <div><strong>Total:</strong> ${total}</div>
              <div><strong>Delivered rate:</strong> ${deliveredPct.toFixed(1)}%</div>
              <div><strong>In Progress:</strong> ${inProgressPct.toFixed(1)}%</div>
              <div><strong>Pending:</strong> ${pendingPct.toFixed(1)}%</div>
              <div><strong>Cancel rate:</strong> ${cancelPct.toFixed(1)}%</div>
              <div><strong>Return rate:</strong> ${returnPct.toFixed(1)}%</div>
            </div>`;
          document.getElementById('orderKpis').innerHTML = kpis;
        })();

        // ===== REVENUE WIDGET JS =====
        (function(){
          const fmtMoney = v => new Intl.NumberFormat('en-US',{maximumFractionDigits:0}).format(v||0);

          // Tabs: dùng nút .rev-tab giống Apply
          document.querySelectorAll('#revTabs .rev-tab').forEach(btn=>{
            btn.addEventListener('click', ()=>{
              // đổi style: active -> btn-primary, inactive -> btn-outline-primary
              document.querySelectorAll('#revTabs .rev-tab').forEach(b=>{
                b.classList.remove('btn-primary');
                b.classList.add('btn-outline-primary');
              });
              btn.classList.remove('btn-outline-primary');
              btn.classList.add('btn-primary');

              // chỉ ẩn/hiện 3 pane của widget này
              document.querySelectorAll('#revTrend, #revPay, #revCoupon').forEach(p=>p.style.display='none');
              document.querySelector(btn.dataset.target).style.display='block';
            });
          });

          // Default range 12 tháng gần nhất
          const to = new Date();
          const toStr = to.toISOString().slice(0,7);
          const from = new Date(); from.setMonth(from.getMonth()-11);
          const fromStr = from.toISOString().slice(0,7);
          document.getElementById('revFrom').value = fromStr;
          document.getElementById('revTo').value   = toStr;

          let cTrend, cPay, cCoupon;

          async function loadRevenueWidget(){
            const from = document.getElementById('revFrom').value + '-01';
            const to   = document.getElementById('revTo').value   + '-28';
            const url  = `{{ route('admin.statistics.revenueWidget') }}` + `?from=${from}&to=${to}`;

            const res = await fetch(url);
            if (!res.ok) { console.error('Load revenue widget failed'); return; }
            const data = await res.json();

            // Trend
            if (cTrend) cTrend.destroy();
        cTrend = new Chart(document.getElementById('chartRevTrend'), {
          type: 'bar',
          data: {
            labels: data.labels,
            datasets: [
              { type:'bar',  label:'Net',  data:data.trend.gross },
              { type:'bar',  label:'Gross',     data:data.trend.net   },
              { type:'line', label:'Orders',          data:data.trend.orders, yAxisID:'y2' }
            ]
          },
              options:{
                responsive:true,
                interaction:{ mode:'index', intersect:false },
                scales:{
                  y:  { beginAtZero:true, ticks:{ callback:(v)=>fmtMoney(v) } },
                  y2: { beginAtZero:true, position:'right', grid:{ drawOnChartArea:false } }
                },
                plugins:{
                  tooltip:{ callbacks:{ label:(ctx)=>{
                    const v = ctx.parsed.y;
                    return (ctx.dataset.type==='line') ? `Orders: ${v}` : `${ctx.dataset.label}: ${fmtMoney(v)}`;
                  }}}
                }
              }
            });

                  // Payment mix (chỉ COD & VNPAY)
                  if (cPay) cPay.destroy();

                  const payLabels = data.payment.map(p => (p.method || 'N/A').toUpperCase());
                  const payValues = data.payment.map(p => p.revenue);

                  // Map màu: VNPAY = đỏ, COD = xanh
                  const payColors = payLabels.map(l => {
                   if (l === 'COD')   return 'rgb(54, 162, 235)';    // xanh dương
                   if (l === 'VNPAY') return 'rgba(255, 99, 132)';
                   if (l === 'VIETQR') return 'rgb(255, 205, 86)'; 
                    return '#6b7280';  // xám fallback nếu có gì ngoài
                  });

                  cPay = new Chart(document.getElementById('chartRevPay'), {
                    type: 'pie',
                    data: {
                      labels: payLabels,
                      datasets: [{ data: payValues, backgroundColor: payColors }]
                    },
                    options: {
                      responsive: true,
                      maintainAspectRatio: false,
                      plugins: {
                        legend: { position: 'bottom' },
                        tooltip: { callbacks: { label: (ctx) => `${ctx.label}: ${fmtMoney(ctx.parsed)}` } }
                      }
                    }
                  });

            // Coupon impact
            if (cCoupon) cCoupon.destroy();
            cCoupon = new Chart(document.getElementById('chartRevCoupon'), {
              type:'bar',
              data:{
                labels:['Revenue','Orders'],
                datasets:[
                  { label:'With coupon',    data:[data.coupon.with.revenue,    data.coupon.with.orders] },
                  { label:'Without coupon', data:[data.coupon.without.revenue, data.coupon.without.orders] }
                ]
              },
              options:{
                responsive:true,
                scales:{ y:{ beginAtZero:true, ticks:{ callback:(v)=>fmtMoney(v) } } },
                plugins:{
                  tooltip:{ callbacks:{ label:(ctx)=>{
                    const isOrders = ctx.dataIndex === 1;
                    const v = ctx.parsed.y;
                    return `${ctx.dataset.label}: ` + (isOrders ? v : fmtMoney(v));
                  }}}
                }
              }
            });
          }

          document.getElementById('revReload').addEventListener('click', loadRevenueWidget);
          loadRevenueWidget();
        })();
    </script>
@endsection
