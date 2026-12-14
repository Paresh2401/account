<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Cheque Print Designer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; margin: 0; padding: 0; }

       /* #date_group{ color:white;}  */
        
        /* --- MAIN PERSISTENT TOOLBAR --- */
        .main-toolbar { position: sticky; top: 0; z-index: 1050; }

        /* --- PROFESSIONAL RULER & GRID CANVAS --- */
        .canvas-container {
            padding: 40px;
            overflow: auto;
            display: flex;
            justify-content: center;
        }

        .cheque-canvas {
            position: relative;
            width: 230mm; /* Expanded width to cover printer margins */
            height: 93mm; /* Standard Indian Cheque Height */
            background-color: #fff;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            
            /* 0.5cm (5mm) Grid for precise placement */
            background-image: 
                linear-gradient(to right, #e9ecef 1px, transparent 1px),
                linear-gradient(to bottom, #e9ecef 1px, transparent 1px);
            background-size: 5mm 5mm;
            
            border-top: 2px solid #dc3545;
            border-left: 2px solid #dc3545;
            border-right: 1px solid #ccc;
            border-bottom: 1px solid #ccc;

            overflow: visible !important; 
        }

        /* --- CALIBRATION GRID (BEHIND TEXT) --- */
        .cal-grid-overlay {
            position: absolute;
            top: 0; left: 0;
            width: 230mm; height: 93mm;
            display: none; 
            flex-wrap: wrap;
            z-index: 1; 
            pointer-events: none; 
        }
        .cal-box {
            width: 5mm; height: 5mm;
            outline: 1px solid rgba(220, 53, 69, 0.4); 
            font-size: 5.5px;
            color: #dc3545;
            display: flex;
            align-items: center;
            justify-content: center;
            box-sizing: border-box;
            font-family: monospace;
        }

        /* --- DRAGGABLE BOXES --- */
        .box {
            position: absolute;
            white-space: nowrap;
            padding: 2px;
            user-select: none;
            color: #000;
            font-weight: bold;
            font-family: Arial, sans-serif;
            z-index: 10; 
        }

        /* Edit Mode Specific Styling */
        body.edit-mode .box {
            cursor: move;
            border: 1px dashed #adb5bd; 
        }
        body.edit-mode .box:hover, 
        body.edit-mode .box.active-element {
            border-color: #0d6efd;
            background-color: rgba(13, 110, 253, 0.08);
            z-index: 20;
        }
        
        /* Hide edit controls by default, show only when body has edit-mode class */
        #editControls { display: none !important; }
        body.edit-mode #editControls { display: flex !important; }

        /* --- PRINT CSS --- */
        @media print {
            @page { size: custom; margin: 0; }
            body { background: #fff; margin: 0; padding: 0; }
            
            /* High specificity to ensure nothing shows up on print */
            body.edit-mode #editControls, #editControls, .no-print, .main-toolbar { display: none !important; }
            
            .canvas-container { padding: 0; display: block; overflow: hidden; }
            
            .cheque-canvas { 
                background-image: none; 
                border: none; 
                box-shadow: none;
                margin: 0;
            }
            .box { border: none !important; background: transparent !important; }
        }
    </style>
</head>
<body>

<!-- 1. PERSISTENT TOP BAR (Always Visible) -->
<div class="no-print bg-white border-bottom shadow-sm p-3 main-toolbar d-flex justify-content-between align-items-center">
    <div>
        <button class="btn btn-secondary fw-bold shadow-sm me-2" onclick="history.back()">
            <i class="fa fa-arrow-left"></i> Back
        </button>
        <button class="btn btn-dark fw-bold shadow-sm" onclick="window.print()">
            <i class="fa fa-print"></i> Print Current
        </button>
        
        <?php if(isset($prevChequeId) && $prevChequeId): ?>
            <a href="<?= BASE_URL ?>/cheques/print/<?= $prevChequeId ?>" class="btn btn-outline-primary ms-2 shadow-sm">
                <i class="fa fa-arrow-left"></i> Prev Cheque
            </a>
        <?php else: ?>
            <button class="btn btn-outline-secondary ms-2 shadow-sm" disabled><i class="fa fa-arrow-left"></i> Prev Cheque</button>
        <?php endif; ?>

        <?php if(isset($nextChequeId) && $nextChequeId): ?>
            <a href="<?= BASE_URL ?>/cheques/print/<?= $nextChequeId ?>" class="btn btn-outline-primary ms-2 shadow-sm">
                Next Cheque <i class="fa fa-arrow-right"></i>
            </a>
        <?php else: ?>
            <button class="btn btn-outline-secondary ms-2 shadow-sm" disabled>Next Cheque <i class="fa fa-arrow-right"></i></button>
        <?php endif; ?>

        <a href="<?= BASE_URL ?>/cheques/batchSelect" class="btn btn-outline-secondary ms-2 shadow-sm">
            <i class="fa fa-list-check"></i> Batch Print Mode
        </a>
    </div>
    <div>
        <button class="btn btn-warning fw-bold shadow-sm" id="editModeBtn" onclick="toggleEditMode()">
            <i class="fa fa-edit"></i> Enter Edit Mode
        </button>
    </div>
</div>

<!-- 2. EDIT CONTROLS (Only visible in Edit Mode) -->
<div id="editControls" class="no-print bg-light border-bottom p-2 justify-content-center align-items-center gap-3 shadow-sm">
    <button class="btn btn-outline-danger btn-sm" onclick="toggleCalibration()">
        <i class="fa fa-th"></i> Toggle Calibration Grid
    </button>
    <button class="btn btn-success btn-sm" onclick="saveLayout()">
        <i class="fa fa-save"></i> Save Layout
    </button>
    
    <!-- Font Size Tool -->
    <div id="fontToolbar" class="input-group input-group-sm ms-4" style="width: auto; display: none;">
        <span class="input-group-text bg-primary text-white fw-bold" id="activeElementName">SELECT ITEM</span>
        <button class="btn btn-outline-secondary bg-white" type="button" onclick="changeFontSize(-1)"><i class="fa fa-minus"></i></button>
        <input type="text" class="form-control text-center fw-bold bg-white" id="fontSizeInput" style="max-width: 60px;" readonly>
        <button class="btn btn-outline-secondary bg-white" type="button" onclick="changeFontSize(1)"><i class="fa fa-plus"></i></button>
    </div>

    <!-- Rotation Tool (Only shows for A/C Payee) -->
    <div id="rotateToolbar" class="input-group input-group-sm ms-3" style="width: auto; display: none;">
        <span class="input-group-text bg-secondary text-white fw-bold"><i class="fa fa-rotate"></i> Angle</span>
        <input type="range" class="form-range mx-2" id="rotationSlider" min="-90" max="90" step="1" style="width: 100px; margin-top: 5px;">
        <span class="input-group-text bg-white fw-bold" id="rotationValue">0°</span>
    </div>
</div>

<!-- 3. CHEQUE CANVAS -->
<div class="canvas-container">
    <div class="cheque-canvas" id="chequeCanvas">

        <div id="payee_name" class="box"
             style="left:<?= $layout['payee_name']['left'] ?? '20mm' ?>;
                    top:<?= $layout['payee_name']['top'] ?? '22mm' ?>;
                    font-size:<?= $layout['payee_name']['font_size'] ?? '16px' ?>;">
            ** <?= htmlspecialchars($cheque['payee_name']) ?> **
        </div>

        <div id="amount_words" class="box"
             style="left:<?= $layout['amount_words']['left'] ?? '25mm' ?>;
                    top:<?= $layout['amount_words']['top'] ?? '32mm' ?>;
                    font-size:<?= $layout['amount_words']['font_size'] ?? '14px' ?>;
                    width: 110mm; white-space: normal; line-height: 1.8;">
            <?= $amountInWords ?>
        </div>

        <div id="amount_numbers" class="box"
             style="left:<?= $layout['amount_numbers']['left'] ?? '160mm' ?>;
                    top:<?= $layout['amount_numbers']['top'] ?? '42mm' ?>;
                    font-size:<?= $layout['amount_numbers']['font_size'] ?? '16px' ?>;">
            <?php
function formatIndianCurrency($number) {
    $number = (string)$number;

    if (strpos($number, '.') !== false) {
        [$integer, $decimal] = explode('.', $number);
        $decimal = '.' . $decimal;
    } else {
        $integer = $number;
        $decimal = '.00';
    }

    $lastThree = substr($integer, -3);
    $restUnits = substr($integer, 0, -3);

    if ($restUnits != '') {
        $restUnits = preg_replace("/\B(?=(\d{2})+(?!\d))/", ",", $restUnits);
        $formatted = $restUnits . "," . $lastThree;
    } else {
        $formatted = $lastThree;
    }

    return $formatted . $decimal;
}
?>

** <?= formatIndianCurrency($cheque['amount']) ?> /-
        </div>

        <div id="date_group" class="box"
             style="left:<?= $layout['date_group']['left'] ?? '155mm' ?>;
                    top:<?= $layout['date_group']['top'] ?? '8mm' ?>;
                    font-size:<?= $layout['date_group']['font_size'] ?? '16px' ?>;
                    letter-spacing: 0px;
                    display: flex;">
            <?php
            $dateStr = date('dmY', strtotime($cheque['cheque_date']));
            for($i = 0; $i < 8; $i++) {
                echo '<span style="width: 5mm; display: inline-flex; justify-content: center; align-items: center;">' . $dateStr[$i] . '</span>';
            }
            ?>
        </div>

        <div id="ac_payee" class="box"
             data-rotation="<?= $layout['ac_payee']['rotation'] ?? '0' ?>"
             style="left:<?= $layout['ac_payee']['left'] ?? '10mm' ?>;
                    top:<?= $layout['ac_payee']['top'] ?? '5mm' ?>;
                    font-size:<?= $layout['ac_payee']['font_size'] ?? '14px' ?>;
                    transform: rotate(<?= $layout['ac_payee']['rotation'] ?? '0' ?>deg);
                    border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 2px 10px;">
            A/C PAYEE ONLY
        </div>

    </div>
</div>

<!-- VERIFICATION DETAILS LOG (Will not print) -->
<div class="container no-print mt-4 mb-5" style="max-width: 800px;">
    <div class="card shadow-sm border-info">
        <div class="card-header bg-info text-white fw-bold">
            <i class="fa fa-info-circle"></i> Cheque Verification Details
        </div>
        <div class="card-body bg-white">
            <div class="row mb-2">
                <div class="col-md-4">
                    <span class="text-muted small">Cheque Number:</span><br>
                    <span class="fw-bold fs-5 text-primary"><?= htmlspecialchars($cheque['cheque_number'] ?? 'N/A') ?></span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small">Date:</span><br>
                    <span class="fw-bold fs-5"><?= date('d-m-Y', strtotime($cheque['cheque_date'])) ?></span>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small">Amount:</span><br>
                    <span class="fw-bold fs-5 text-success">₹ <?= number_format($cheque['amount'], 2) ?></span>
                </div>
            </div>
            <hr>
            <div class="row">
                <div class="col-md-6">
                    <span class="text-muted small">Payee Name:</span><br>
                    <span class="fw-bold"><?= htmlspecialchars($cheque['payee_name']) ?></span>
                </div>
                <div class="col-md-3">
                    <span class="text-muted small">Voucher No:</span><br>
                    <span class="fw-bold"><?= htmlspecialchars($cheque['voucher_number'] ?? 'N/A') ?></span>
                </div>
                <div class="col-md-3">
                    <span class="text-muted small">Head:</span><br>
                    <span class="fw-bold"><?= htmlspecialchars($cheque['head_name'] ?? 'N/A') ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let isEditMode = false;
    let isCalibrationMode = false;
    let calOverlay = null;
    let activeElement = null;
    let isDragging = false;
    let initialX, initialY, xOffset = 0, yOffset = 0;

    const boxes = document.querySelectorAll('.box');
    const canvas = document.getElementById('chequeCanvas');
    const editControls = document.getElementById('editControls');
    const fontToolbar = document.getElementById('fontToolbar');
    const rotateToolbar = document.getElementById('rotateToolbar');
    const fontSizeInput = document.getElementById('fontSizeInput');
    const rotationSlider = document.getElementById('rotationSlider');
    const rotationValue = document.getElementById('rotationValue');
    const activeNameLabel = document.getElementById('activeElementName');

    function toggleEditMode() {
        isEditMode = !isEditMode;
        const btn = document.getElementById('editModeBtn');
        
        if (isEditMode) {
            btn.classList.replace('btn-warning', 'btn-danger');
            btn.innerHTML = '<i class="fa fa-times"></i> Exit Edit Mode';
            document.body.classList.add('edit-mode');
            // We no longer set JS display property here, CSS handles it!
        } else {
            btn.classList.replace('btn-danger', 'btn-warning');
            btn.innerHTML = '<i class="fa fa-edit"></i> Enter Edit Mode';
            document.body.classList.remove('edit-mode');
            
            fontToolbar.style.display = 'none';
            rotateToolbar.style.display = 'none';
            
            boxes.forEach(b => b.classList.remove('active-element'));
            activeElement = null;
            if (isCalibrationMode) toggleCalibration();
        }
    }

    function toggleCalibration() {
        if (!calOverlay) {
            calOverlay = document.createElement('div');
            calOverlay.className = 'cal-grid-overlay';
            calOverlay.id = 'calGrid';
            
            // Generate 828 boxes (46 cols x 18 rows) for the 230mm canvas
            let boxCount = 1;
            for(let r=0; r<18; r++) {
                for(let c=0; c<46; c++) {
                    let b = document.createElement('div');
                    b.className = 'cal-box';
                    b.innerText = boxCount++;
                    calOverlay.appendChild(b);
                }
            }
            canvas.appendChild(calOverlay);
        }
        isCalibrationMode = !isCalibrationMode;
        calOverlay.style.display = isCalibrationMode ? 'flex' : 'none';
    }

    boxes.forEach(box => {
        box.addEventListener('mousedown', function(e) {
            if (!isEditMode) return; 
            
            boxes.forEach(b => b.classList.remove('active-element'));
            activeElement = this;
            this.classList.add('active-element');
            
            fontToolbar.style.display = 'flex';
            activeNameLabel.innerText = this.id.replace('_', ' ').toUpperCase();
            fontSizeInput.value = window.getComputedStyle(this).fontSize;

            // Only show Rotation Tool for A/C Payee
            if (this.id === 'ac_payee') {
                rotateToolbar.style.display = 'flex';
                let currentRot = this.getAttribute('data-rotation') || '0';
                rotationSlider.value = currentRot;
                rotationValue.innerText = currentRot + '°';
            } else {
                rotateToolbar.style.display = 'none';
            }

            let rect = this.getBoundingClientRect();
            initialX = e.clientX - rect.left;
            initialY = e.clientY - rect.top;
            isDragging = true;
            e.preventDefault();
        });
    });

    document.addEventListener('mousemove', function(e) {
        if (isDragging && activeElement && isEditMode) {
            e.preventDefault();
            let canvasRect = canvas.getBoundingClientRect();
            let newLeft = e.clientX - canvasRect.left - initialX;
            let newTop = e.clientY - canvasRect.top - initialY;
            activeElement.style.left = newLeft + 'px';
            activeElement.style.top = newTop + 'px';
        }
    });

    document.addEventListener('mouseup', function() { isDragging = false; });

    document.addEventListener('mousedown', function(e) {
        if (isEditMode && !e.target.closest('.box') && !e.target.closest('#editControls')) {
            boxes.forEach(b => b.classList.remove('active-element'));
            fontToolbar.style.display = 'none';
            rotateToolbar.style.display = 'none';
            activeElement = null;
        }
    });

    function changeFontSize(direction) {
        if (!activeElement || !isEditMode) return;
        let currentSize = parseFloat(window.getComputedStyle(activeElement).fontSize);
        let newSize = currentSize + direction;
        activeElement.style.fontSize = newSize + 'px';
        fontSizeInput.value = newSize + 'px';
    }

    // Rotation Control logic
    rotationSlider.addEventListener('input', function() {
        if (!activeElement || !isEditMode || activeElement.id !== 'ac_payee') return;
        let val = this.value;
        activeElement.style.transform = 'rotate(' + val + 'deg)';
        activeElement.setAttribute('data-rotation', val);
        rotationValue.innerText = val + '°';
    });

    function saveLayout() {
        const layoutData = {};
        
        boxes.forEach(box => {
            // Get the raw inline style string
            let leftStyle = box.style.left || '0px';
            let topStyle = box.style.top || '0px';
            
            let leftMm, topMm;

            // SMART CONVERSION: 
            // If it contains 'mm', it wasn't moved, so just keep the number.
            // If it doesn't contain 'mm' (it's in px), divide by 3.7795 to convert to mm.
            if (leftStyle.includes('mm')) {
                leftMm = parseFloat(leftStyle).toFixed(2);
            } else {
                leftMm = (parseFloat(leftStyle) / 3.7795).toFixed(2);
            }

            if (topStyle.includes('mm')) {
                topMm = parseFloat(topStyle).toFixed(2);
            } else {
                topMm = (parseFloat(topStyle) / 3.7795).toFixed(2);
            }

            let fontSize = window.getComputedStyle(box).fontSize;
            let rotation = box.getAttribute('data-rotation') || '0';

            layoutData[box.id] = { 
                left: leftMm + 'mm', 
                top: topMm + 'mm', 
                font_size: fontSize,
                rotation: rotation
            };
        });

        fetch('<?= BASE_URL ?>/cheque-layout/save', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(layoutData)
        }).then(res => res.json())
          .then(data => {
              if(data.success) alert('Layout saved successfully!');
              else alert('Layout triggered for save locally.');
          })
          .catch(err => {
              console.error(err);
              alert('Save triggered. Ensure your database route exists.');
          });
    }
</script>
</body>
</html>