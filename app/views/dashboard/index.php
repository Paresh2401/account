<?php require __DIR__ . '/../layouts/header.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- ================= TOP BAR ================= -->
<div class="erp-topbar">
    <div>
        <h3 data-en="Finance Dashboard" data-gu="નાણાકીય ડેશબોર્ડ"></h3>
        <small data-en="Overview of financial activities" data-gu="નાણાકીય કામગીરીની ઝાંખી"></small>
    </div>

    <div class="top-actions">
        <!-- shows TARGET language -->
        <button id="langToggle" class="lang-btn">GU</button>
        <span class="date-badge">
            <i class="fa fa-calendar"></i> <?= date('F Y') ?>
        </span>
    </div>
</div>

<!-- ================= KPI CARDS ================= -->
<div class="row g-3 mb-4">

    <div class="col-lg-3 col-md-6">
        <div class="kpi blue">
            <span class="kpi-title" data-en="Total Bills" data-gu="કુલ બિલ"></span>
            <h2><?= number_format($stats['bills']['total']) ?></h2>
            <small data-en="This month: <?= $stats['bills']['month'] ?>" 
                   data-gu="આ મહિને: <?= $stats['bills']['month'] ?>"></small>
            <i class="fa fa-file-invoice"></i>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="kpi amber">
            <span class="kpi-title" data-en="Pending Cheques" data-gu="બાકી ચેક"></span>
            <h2><?= number_format($stats['pending']['total']) ?></h2>
            <small data-en="Added this month: <?= $stats['pending']['month'] ?>" 
                   data-gu="આ મહિને ઉમેરાયેલ: <?= $stats['pending']['month'] ?>"></small>
            <i class="fa fa-hourglass-half"></i>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="kpi green">
            <span class="kpi-title" data-en="Cleared Cheques" data-gu="ક્લિયર થયેલ ચેક"></span>
            <h2><?= number_format($stats['cleared']['total']) ?></h2>
            <small data-en="Cleared this month: <?= $stats['cleared']['month'] ?>" 
                   data-gu="આ મહિને ક્લિયર: <?= $stats['cleared']['month'] ?>"></small>
            <i class="fa fa-check-double"></i>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="kpi dark">
            <span class="kpi-title" data-en="Total Vouchers" data-gu="કુલ વાઉચર"></span>
            <h2><?= number_format($stats['vouchers']['total']) ?></h2>
            <small data-en="Generated this month: <?= $stats['vouchers']['month'] ?>" 
                   data-gu="આ મહિને જનરેટ: <?= $stats['vouchers']['month'] ?>"></small>
            <i class="fa fa-receipt"></i>
        </div>
    </div>

</div>

<!-- ================= OPERATIONS & REPORTS ================= -->
<div class="row g-4 mb-4">

    <div class="col-md-6">
        <div class="panel">
            <div class="panel-title" data-en="Daily Operations" data-gu="દૈનિક કામગીરી"></div>
            <div class="action-grid">
                <a href="<?= BASE_URL ?>/bills/create"><i class="fa fa-plus"></i><span data-en="Create Bill" data-gu="બિલ બનાવો"></span></a>
                <a href="<?= BASE_URL ?>/bills"><i class="fa fa-list"></i><span data-en="Bill History" data-gu="બિલ યાદી"></span></a>
                <a href="<?= BASE_URL ?>/cheques/manage"><i class="fa fa-check-double"></i><span data-en="Cheque Manager" data-gu="ચેક મેનેજર"></span></a>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="panel">
    <div class="panel-title" data-en="Registers & Reports" data-gu="રજીસ્ટર અને અહેવાલ"></div>

			
    <div class="report-grid">
        <a href="<?= BASE_URL ?>/reports/bill-register">
    <i class="fa fa-file-lines"></i>
    <span data-en="Bill Register" data-gu="બિલ રજીસ્ટર"></span>
</a>

<a href="<?= BASE_URL ?>/reports/cheque-register">
    <i class="fa fa-book"></i>
    <span data-en="Cheque Register" data-gu="ચેક રજીસ્ટર"></span>
</a>

<a href="<?= BASE_URL ?>/reports/voucher-register">
    <i class="fa fa-clipboard-list"></i>
    <span data-en="Voucher Register" data-gu="વાઉચર રજીસ્ટર"></span>
</a>

<a href="<?= BASE_URL ?>/classification/report">
    <i class="fa fa-layer-group"></i>
    <span data-en="View Classifications" data-gu="ક્લાસિફિકેશન જુઓ"></span>
</a>

<a href="<?= BASE_URL ?>/hierarchy/index">
    <i class="fa fa-sitemap"></i>
    <span data-en="View Hierarchy" data-gu="હેડ શોધો"></span>
</a>

<a href="<?= BASE_URL ?>/reports/payee-balance-sheet/">
    <i class="fa fa-book-open"></i>
    <span data-en="Ledger" data-gu="ખાતાવહી"></span>
</a>
		
<a href="<?= BASE_URL ?>/reports/detail-wise-ledger">
    <i class="fa fa-book"></i>
    <span data-en="Head wise Ledger" data-gu="હેડ મુજબ ખાતાવહી"></span>
</a>

<a href="<?= BASE_URL ?>/budgets">
    <i class="fa fas fa-wallet"></i>
    <span data-en="Budget" data-gu="બજેટ"></span>
</a>		
    </div>
</div>

    </div>

</div>

<!-- ================= ANALYTICS (CHARTS) ================= -->
<div class="row g-4 mb-4">

    <div class="col-md-8">
        <div class="panel">
            <div class="panel-title" data-en="Monthly Expense Trend" data-gu="માસિક ખર્ચ પ્રવાહ"></div>
            <canvas id="monthlyChart" height="120"></canvas>
        </div>
    </div>

    <div class="col-md-4">
        <div class="panel">
            <div class="panel-title" data-en="Expense by Head" data-gu="હેડ મુજબ ખર્ચ"></div>
            <canvas id="headChart" height="240"></canvas>
        </div>
    </div>

</div>

<!-- ================= QUICK LINKS (BOTTOM) ================= -->
<div class="panel mb-5">
    <div class="panel-title" data-en="Quick Links" data-gu="ઝડપી લિંક્સ"></div>

    <div class="quick-links">
		
       <a href="<?= BASE_URL ?>/banks">
    <i class="fa fa-building-columns"></i>
    <span data-en="Banks" data-gu="બેંક"></span>
</a>

<a href="<?= BASE_URL ?>/head-details">
    <i class="fa fa-list-check"></i>
    <span data-en="Head Details" data-gu="હેડ વિગતો"></span>
</a>

<a href="<?= BASE_URL ?>/cheque-rules">
    <i class="fa fa-gavel"></i>
    <span data-en="Cheque Rules" data-gu="ચેક નિયમો"></span>
</a>

<a href="<?= BASE_URL ?>/classifications">
    <i class="fa fa-sitemap"></i>
    <span data-en="Classification map" data-gu="ક્લાસીફિકેશન મેપિંગ"></span>
</a>

<a href="<?= BASE_URL ?>/payees">
    <i class="fa fa-users"></i>
    <span data-en="Payees" data-gu="પેયમેન્ટ હોલ્ડર"></span>
</a>
		

        <?php if($_SESSION['role']==='admin'): ?>
            <a href="<?= BASE_URL ?>/financial-years"><i class="fa fa-calendar"></i><span data-en="Sessions" data-gu="સત્ર"></span></a>
            <a href="<?= BASE_URL ?>/users"><i class="fa fa-users"></i><span data-en="Users" data-gu="વપરાશકર્તા"></span></a>
        <?php endif; ?>
    </div>
</div>

<!-- ================= STYLES ================= -->
<style>
.erp-topbar{background:#1f2937;color:#fff;padding:16px 20px;border-radius:10px;
display:flex;justify-content:space-between;align-items:center;margin-bottom:20px}
.top-actions{display:flex;gap:10px;align-items:center}
.lang-btn{background:#2563eb;color:#fff;border:none;padding:6px 14px;border-radius:6px;font-weight:700}
.date-badge{background:#111827;padding:8px 12px;border-radius:6px}

.kpi{color:#fff;padding:18px;border-radius:12px;position:relative}
.kpi-title{font-size:.75rem;text-transform:uppercase;opacity:.9}
.kpi h2{font-weight:800;margin:6px 0}
.kpi small{opacity:.85}
.kpi i{position:absolute;right:12px;top:12px;font-size:3rem;opacity:.2}
.blue{background:#1e40af}.amber{background:#92400e}.green{background:#065f46}.dark{background:#111827}

.panel{background:#fff;border:1px solid #d1d5db;border-radius:10px;padding:16px}
.panel-title{font-weight:700;border-left:4px solid #2563eb;padding-left:10px;margin-bottom:14px}

.action-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:12px}
.action-grid a,.quick-links a{
    display:flex;gap:10px;align-items:center;
    background:#f8fafc;border:1px solid #cbd5e1;
    padding:14px;border-radius:8px;
    text-decoration:none;color:#111;font-weight:600
}
.action-grid i,.quick-links i{color:#2563eb}

.report-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
.report-grid a{
    background:#111827;color:#fff;
    padding:16px;border-radius:8px;
    text-align:center;text-decoration:none
}
.report-grid i{display:block;font-size:1.6rem;margin-bottom:6px}

.quick-links{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(160px,1fr));
    gap:12px
}
</style>

<!-- ================= SCRIPTS ================= -->
<script>
let currentLang = 'en';

function applyLanguage(lang){
    document.querySelectorAll('[data-en]').forEach(el=>{
        el.innerText = el.dataset[lang];
    });
}

document.getElementById('langToggle').addEventListener('click',()=>{
    currentLang = currentLang === 'en' ? 'gu' : 'en';
    applyLanguage(currentLang);
    document.getElementById('langToggle').innerText = currentLang === 'en' ? 'GU' : 'EN';
});

// Charts
const monthlyData = <?= json_encode($monthlyData) ?>;
new Chart(document.getElementById('monthlyChart'),{
    type:'line',
    data:{
        labels:monthlyData.map(d=>d.month_label),
        datasets:[{
            data:monthlyData.map(d=>d.total),
            borderColor:'#2563eb',
            borderWidth:2,
            fill:false
        }]
    },
    options:{plugins:{legend:{display:false}},scales:{y:{beginAtZero:true}}}
});

const headData = <?= json_encode($headData) ?>;
new Chart(document.getElementById('headChart'),{
    type:'doughnut',
    data:{
        labels:headData.map(d=>d.head_name),
        datasets:[{data:headData.map(d=>d.total)}]
    },
    options:{cutout:'60%',plugins:{legend:{position:'bottom'}}}
});

applyLanguage('en');
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
