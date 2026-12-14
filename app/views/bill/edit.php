<?php require __DIR__ . '/../layouts/header.php'; ?>

<style>

/* ===== ERP THEME ===== */
body{
    font-family:"Noto Sans Gujarati","Shruti",system-ui;
    background:#eef1f5;
}

/* ===== HEADER ===== */
.page-header{
    background:#2f3e4d;
    color:#fff;
    padding:18px 22px;
    border-radius:10px;
    box-shadow:0 2px 6px rgba(0,0,0,.15);
}

/* ===== CARD ===== */
.card{ border-radius:12px; }

/* ===== MATRIX CONTAINER ===== */
.matrix-container{
    transition:all .35s ease;
    background:#fff;
    border-radius:12px;
    box-shadow:0 6px 18px rgba(0,0,0,.08);
    padding:10px;
}

/* Progressive sizes */
.matrix-size-1{ max-width:700px; margin:auto; }
.matrix-size-2{ max-width:900px; margin:auto; }
.matrix-size-3{ max-width:1100px; margin:auto; }
.matrix-size-4{ max-width:1300px; margin:auto; }
.matrix-size-full{ max-width:100%; }

/* ===== TABLE ===== */
#matrixTable{
    table-layout:fixed;
    min-width:100%;
}

/* Header */
#matrixTable th{
    background:#f1f3f6;
    font-size:14px;
}

/* Sticky header */
#matrixTable thead th{
    position:sticky;
    top:0;
    z-index:5;
}

/* First column */
#matrixTable th:first-child,
#matrixTable td:first-child{
    width:260px;
    min-width:260px;
    max-width:260px;
    position:sticky;
    left:0;
    background:#fff;
    z-index:4;
}

/* Last column */
#matrixTable th:last-child,
#matrixTable td:last-child{
    width:160px;
    min-width:160px;
    max-width:160px;
    position:sticky;
    right:0;
    background:#f0f2f5;
    z-index:4;
}

/* Middle columns */
#matrixTable th:not(:first-child):not(:last-child),
#matrixTable td:not(:first-child):not(:last-child){
    width:200px;
    min-width:200px;
}

/* Inputs */
.amount-input{
    height:36px;
    font-weight:600;
}

/* Formula readonly */
input[readonly]{
    background:#e9f2ff !important;
    cursor:not-allowed;
}

/* Totals */
.row-total{
    background:#f0f2f5 !important;
    font-weight:700;
}

/* Scroll */
.table-responsive{
    overflow-x:auto;
    padding-bottom:80px;
}

/* Footer */
.form-footer{
    background:#fff;
    border-top:1px solid #dcdfe3;
    padding:14px 18px;
    margin-top:20px;
    position:sticky;
    bottom:0;
    z-index:10;
}

.helper{
    font-size:12px;
    color:#6c757d;
}

.lock-icon{
    color:#0d6efd;
    margin-left:6px;
}

</style>

<!-- ================= HEADER ================= -->
<div class="d-flex justify-content-between align-items-center mb-4 page-header">

<div>
<h5 class="mb-1 fw-bold">
<i class="fa fa-pen-to-square"></i>
બિલ સુધારો (Edit Bill Matrix)
</h5>
<div class="helper">
Auto Calculated Fields Locked 🔒
</div>
</div>

<a href="<?= BASE_URL ?>/bills"
class="btn btn-light btn-sm">
<i class="fa fa-list"></i> Back
</a>

</div>

<form method="POST"
action="<?= BASE_URL ?>/bills/store"
id="billForm">

<input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
<input type="hidden" name="bill_id" value="<?= $bill['bill_id'] ?>">
<input type="hidden" name="save_mode" id="saveMode" value="draft">

<!-- ================= DETAILS ================= -->
<div class="card shadow-sm mb-4">
<div class="card-header bg-white fw-bold">
📄 બિલ વિગતો
</div>

<div class="card-body">
<div class="row g-3">

<?php 
$currentHeadName='Unknown Head';
foreach($heads as $h){
if($h['head_id']==$bill['head_id']){
$currentHeadName=$h['head_name']; break;
}}
?>

<div class="col-md-3">
<label class="form-label fw-bold">સદર</label>
<input type="text"
class="form-control bg-light fw-bold"
value="<?= htmlspecialchars($currentHeadName) ?>"
readonly>
<input type="hidden"
name="head_id"
value="<?= $bill['head_id'] ?>">
</div>

<div class="col-md-3">
<label class="form-label fw-bold">તારીખ</label>
<input type="date" class="form-control" name="bill_date" value="<?= htmlspecialchars($bill['bill_date']) ?>" required>
</div>
<div class="col-md-3">
<label class="form-label fw-bold">Bill No.</label>
<input type="text" class="form-control" name="bill_number" value="<?= htmlspecialchars($bill['bill_number'] ?? '') ?>" placeholder="e.g. 1-5">
</div>
<div class="col-md-3">
<label class="form-label fw-bold">વર્ણન</label>
<input type="text"
class="form-control"
name="description"
value="<?= htmlspecialchars($bill['description'] ?? '') ?>">
</div>

</div>
</div>
</div>

<!-- ================= MATRIX ================= -->
<div id="matrixContainer"
class="matrix-container matrix-size-1">

<div class="card shadow-sm mb-4">

<div class="card-header bg-primary text-white d-flex justify-content-between">
<b>💰 બિલ રકમ વિગત</b>
<button type="button"
class="btn btn-light btn-sm fw-bold"
onclick="addColumn()">+ Sub-Bill</button>
</div>

<div class="table-responsive">

<table class="table table-bordered mb-0"
id="matrixTable">

<thead>
<tr id="headerRow">
<th class="ps-3">વિગત</th>
<th class="text-end pe-3">કુલ</th>
</tr>
</thead>

<tbody id="matrixBody">
<tr>
<td colspan="10"
class="text-center py-5">
<div class="spinner-border text-primary"></div>
</td>
</tr>
</tbody>

</table>
</div>
</div>
</div>

<!-- ================= FOOTER ================= -->
<div class="form-footer d-flex justify-content-between">

<div class="helper">
🔒 Locked = Auto Calculated
</div>

<div>
    <button type="button" 
            class="btn btn-primary" 
            onclick="submitBill('final')">
        <i class="fa fa-save"></i> Update Bill
    </button>
</div>

</div>

</form>

<script>

let detailsList=[];
let colCount=0;
const existingSubBills=<?= json_encode(array_values($subBills ?? [])) ?>;
const currentHeadId=<?= (int)$bill['head_id'] ?>;

/* ===== RESIZE ===== */
function updateMatrixSize(){

    const c=document.getElementById('matrixContainer');

    c.classList.remove(
        'matrix-size-1','matrix-size-2',
        'matrix-size-3','matrix-size-4',
        'matrix-size-full'
    );

    if(colCount<=1) c.classList.add('matrix-size-1');
    else if(colCount==2) c.classList.add('matrix-size-2');
    else if(colCount==3) c.classList.add('matrix-size-3');
    else if(colCount==4) c.classList.add('matrix-size-4');
    else c.classList.add('matrix-size-full');
}

/* ===== LOAD ===== */
document.addEventListener("DOMContentLoaded",function(){

    fetch('<?= BASE_URL ?>/bills/details-by-head?head_id='+currentHeadId)
    .then(res=>res.json())
    .then(data=>{

        detailsList=data;
        renderBaseTable();

        if(existingSubBills.length>0){
            existingSubBills.forEach(sb=>addColumn(sb));
        }else{
            addColumn();
        }

        updateMatrixSize();

        // Calculate initial values for all columns
        for(let i=0;i<colCount;i++) {
            calculateColumn(i);
            updateSuggestions(i);
        }
        calcRowTotals();
    });
});

/* ===== RENDER BASE ===== */
function renderBaseTable(){

    const tbody=document.getElementById('matrixBody');
    tbody.innerHTML='';

    detailsList.forEach(d=>{

        const tr=document.createElement('tr');
        tr.dataset.rowDetailId=d.detail_id;

        // --- CPF RULE DETECTION ---
        let cpfSourceId = null;
        try {
            if(d.calculation_rule) {
                const rule = JSON.parse(d.calculation_rule);
                if(rule.type === 'CPF_GOVT') cpfSourceId = rule.source_detail_id;
            }
        } catch(e){}

        // Only add dataset.rule if it's NOT a CPF field
        // This prevents the generic calculator from overwriting manual CPF entries
        if(d.calculation_rule && !cpfSourceId)
            tr.dataset.rule=d.calculation_rule;

        const lockIcon = (d.calculation_rule && !cpfSourceId)
            ? '<i class="fa fa-lock lock-icon" title="Auto Calculated"></i>'
            : '';

        tr.innerHTML=`
        <td class="ps-3">
            <b>${d.detail_name}</b> ${lockIcon}<br>
            <small class="text-muted">${d.detail_type}</small>
        </td>
        <td class="text-end pe-3 row-total">0.00</td>`;

        tbody.appendChild(tr);
    });
}

/* ===== ADD COLUMN ===== */
function addColumn(subBillData=null){

    const idx=colCount++;
    updateMatrixSize();

    const sbName=subBillData?subBillData.name:'';
    const amounts=subBillData?subBillData.amounts:{};

    // 1. Create Header
    const th=document.createElement('th');
    th.innerHTML=`
    <div class="input-group input-group-sm">
        <input type="text"
            name="sub_bills[${idx}][name]"
            class="form-control fw-bold"
            value="${sbName}" required>
        <button type="button"
            class="btn btn-outline-danger"
            onclick="removeColumn(this)">×</button>
    </div>`;

    const headerRow = document.getElementById('headerRow');
    headerRow.insertBefore(th,headerRow.lastElementChild);

    // 2. Create Inputs
    document.querySelectorAll('#matrixBody tr')
    .forEach(tr=>{

        const dId=tr.dataset.rowDetailId;
        const isAuto=!!tr.dataset.rule; // Only true if NOT CPF (due to renderBaseTable logic)
        const val=amounts[dId]??0;

        // Prepare CPF Suggestion Logic
        let suggestionHtml = '';
        let isCpf = false;
        try {
            const det = detailsList.find(x => x.detail_id == dId);
            if(det && det.calculation_rule && det.calculation_rule.includes('CPF_GOVT')) {
                const rule = JSON.parse(det.calculation_rule);
                if(rule.type === 'CPF_GOVT') {
                    isCpf = true;
                    // Fixed: String concatenation
                    suggestionHtml = '<div class="text-primary small text-end suggestion-box" ' + 
                                     'data-source-id="' + rule.source_detail_id + '" ' + 
                                     'style="font-size:0.75rem; margin-top:2px;"></div>';
                }
            }
        } catch(e){ console.error(e); }

        // ReadOnly logic: Locked if Auto AND Not CPF (redundant check but safe)
        const isReadOnly = isAuto && !isCpf;

        const td=document.createElement('td');
        td.innerHTML=`
        <input type="number" step="0.01"
            name="sub_bills[${idx}][amounts][${dId}]"
            class="form-control form-control-sm text-end amount-input col-${idx}"
            data-col-index="${idx}"
            data-detail-id="${dId}"
            value="${val}"
            ${isReadOnly?'readonly':''}
            oninput="handleInput(this)">
        ${suggestionHtml}`;

        tr.insertBefore(td,tr.lastElementChild);
    });
}

/* ===== REMOVE ===== */
function removeColumn(btn){

    const idx=btn.closest('th').cellIndex;
    btn.closest('th').remove();

    document.querySelectorAll('#matrixBody tr')
    .forEach(tr=>{ if(tr.cells[idx]) tr.deleteCell(idx); });

    colCount--;
    updateMatrixSize();
    calcRowTotals();
}

/* ===== CALC HANDLER ===== */
function handleInput(input){
    const colIdx = input.dataset.colIndex;
    calculateColumn(colIdx);
    updateSuggestions(colIdx);
    calcRowTotals();
}

/* ===== UPDATE SUGGESTIONS ===== */
function updateSuggestions(colIdx) {
    const colInputs = document.querySelectorAll(`.col-${colIdx}`);
    
    colInputs.forEach(inp => {
        const parentTd = inp.parentElement;
        const box = parentTd.querySelector('.suggestion-box');
        
        if(box) {
            const sourceId = box.dataset.sourceId;
            const sourceInput = document.querySelector(`.col-${colIdx}[data-detail-id="${sourceId}"]`);
            
            if(sourceInput) {
                const val = parseFloat(sourceInput.value) || 0;
                if(val > 0) {
                    // Estimate 14% based on 10% (Ratio 1.4)
                    const est = (val * 1.4).toFixed(0);
                    box.innerText = `Sugg: ${est}`;
                } else {
                    box.innerText = '';
                }
            }
        }
    });
}

/* ===== CALCULATE FORMULAS ===== */
function calculateColumn(colIdx){

    const inputs=document.querySelectorAll(`.col-${colIdx}`);
    const valMap={};

    inputs.forEach(inp=>{
        valMap[inp.dataset.detailId]=parseFloat(inp.value)||0;
    });

    for(let pass=0;pass<2;pass++){
        document.querySelectorAll('#matrixBody tr')
        .forEach(tr=>{

            const ruleStr=tr.dataset.rule;
            if(!ruleStr) return; // Skip CPF rows as they don't have dataset.rule set

            const dId=tr.dataset.rowDetailId;
            const target=tr.querySelector(`.col-${colIdx}`);

            try{
                const rule=JSON.parse(ruleStr);
                let expr=rule.expression;
                if(!expr) return;

                expr=expr.replace(/\{(\d+)\}/g,
                    (m,id)=>valMap[id]??0);

                const safe=expr.replace(/[^0-9+\-*/().\s]/g,'');

                let result=0;
                if(safe) result=new Function('return '+safe)();

                target.value=result.toFixed(2);
                valMap[dId]=result;

            }catch(e){console.error(e);}
        });
    }
}

/* ===== ROW TOTALS ===== */
function calcRowTotals(){
    document.querySelectorAll('#matrixBody tr')
    .forEach(tr=>{
        let sum=0;
        tr.querySelectorAll('.amount-input')
        .forEach(inp=>sum+=parseFloat(inp.value)||0);
        tr.querySelector('.row-total')
        .innerText=sum.toFixed(2);
    });
}

window.submitBill=function(mode){
    document.getElementById('saveMode').value=mode;
    document.getElementById('billForm').submit();
};

</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>