<?php
$startVal = $startDate ?? date('Y-m-01');
$endVal   = $endDate ?? date('Y-m-t');
?>
<div class="daterange-group" data-daterange-wrapper>
    <i class="bi bi-calendar-range text-primary"></i>
    <input type="text" class="js-daterange-picker" readonly
           data-start="<?= esc($startVal) ?>"
           data-end="<?= esc($endVal) ?>"
           placeholder="Pilih rentang tanggal...">
    <input type="hidden" name="start_date" value="<?= esc($startVal) ?>">
    <input type="hidden" name="end_date" value="<?= esc($endVal) ?>">
</div>
