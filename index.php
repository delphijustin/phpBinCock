<?php
session_start();

// --- Handle timezone selection ---
if (isset($_POST['timezone'])) {
    $_SESSION['timezone'] = $_POST['timezone'];
}

// --- Default timezone ---
$timezone = $_SESSION['timezone'] ?? 'UTC';
date_default_timezone_set($timezone);
$time = date("H:i:s");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>dephijustin Binary Clock</title>
<style>
  body {
    background: #111;
    color: #ff3b00;
    font-family: monospace;
    display: flex;
    flex-direction: column;
    align-items: center;
    height: 100vh;
    justify-content: center;
  }

  form {
    margin-bottom: 1rem;
  }

  select, button {
    background: #222;
    color: #ff3b00;
    border: 1px solid #ff3b00;
    padding: 0.3rem 0.5rem;
    font-size: 1rem;
    margin-right: 0.3rem;
  }

  .clock {
    display: flex;
    gap: 2rem;
    padding: 1rem;
    align-items: center;
  }

  .unit {
    display: flex;
    flex-direction: row;
    gap: 0.5rem;
  }

  .column {
    display: flex;
    flex-direction: column-reverse;
    gap: 0.4rem;
  }

  .bit {
    width: 25px;
    height: 25px;
    background: #300;
    border-radius: 50%;
    box-shadow: 0 0 10px #000 inset;
    transition: background 0.2s, box-shadow 0.2s;
  }

  .bit.on {
    background: #ff3b00;
    box-shadow: 0 0 10px #ff3b00, 0 0 5px #ff3b00 inset;
  }

  .ampm {
    font-size: 2rem;
    font-weight: bold;
    margin-left: 1rem;
    color: #ff3b00;
    text-shadow: 0 0 10px #ff3b00;
    width: 80px;
    text-align: center;
  }

  .label {
    font-size: 2rem;
    color: #ff3b00;
    margin-top: 1.5rem;
    letter-spacing: 0.2rem;
    text-shadow: 0 0 10px #ff3b00;
  }
</style>
</head>
<body>

<!-- 🌍 Timezone selector -->
<form method="POST">
  <select name="timezone" onchange="this.form.submit()">
    <?php
    $zones = DateTimeZone::listIdentifiers();
    foreach ($zones as $zone) {
        $selected = $zone === $timezone ? 'selected' : '';
        echo "<option value=\"$zone\" $selected>$zone</option>";
    }
    ?>
  </select>
</form>

<!-- 🕒 Binary Clock -->
<div class="clock">
  <div class="unit" id="hour"></div>
  <div class="unit" id="minute"></div>
  <div class="unit" id="second"></div>
  <div class="ampm" id="ampm">AM</div>
</div>
<div class="label" id="label"><?php echo $time; ?> (<?php echo htmlspecialchars($timezone); ?>)</div>

<script>
// --- Helper to build columns (tens and ones) ---
function createColumn(bits) {
  const col = document.createElement('div');
  col.className = 'column';
  for (let i = 0; i < bits; i++) {
    const bit = document.createElement('div');
    bit.className = 'bit';
    col.appendChild(bit);
  }
  return col;
}

function createUnit(id, tensBits, onesBits) {
  const unit = document.getElementById(id);
  const tensCol = createColumn(tensBits);
  const onesCol = createColumn(onesBits);
  unit.appendChild(tensCol);
  unit.appendChild(onesCol);
  return {
    tens: Array.from(tensCol.children),
    ones: Array.from(onesCol.children)
  };
}

// 🕒 Create the 2-column units
const hourUnit = createUnit('hour', 2, 4);     // 12-hour format
const minuteUnit = createUnit('minute', 3, 4);
const secondUnit = createUnit('second', 3, 4);

function updateColumn(bits, value) {
  const bin = value.toString(2).padStart(bits.length, '0').split('').reverse();
  bits.forEach((bit, i) => bit.classList.toggle('on', bin[i] === '1'));
}

function updateUnit(unit, value) {
  const tens = Math.floor(value / 10);
  const ones = value % 10;
  updateColumn(unit.tens, tens);
  updateColumn(unit.ones, ones);
}

// 🕰 Initialize server time
let serverTime = "<?php echo $time; ?>".split(':');
let current = new Date();
current.setHours(parseInt(serverTime[0]));
current.setMinutes(parseInt(serverTime[1]));
current.setSeconds(parseInt(serverTime[2]));

function tickClock() {
  current.setSeconds(current.getSeconds() + 1);

  let h24 = current.getHours();
  let m = current.getMinutes();
  let s = current.getSeconds();

  // Convert 24h to 12h format
  let ampm = h24 >= 12 ? 'PM' : 'AM';
  let h = h24 % 12;
  if (h === 0) h = 12;

  updateUnit(hourUnit, h);
  updateUnit(minuteUnit, m);
  updateUnit(secondUnit, s);
  document.getElementById('ampm').textContent = ampm;

  document.getElementById('label').textContent =
    String(h).padStart(2,'0') + ':' +
    String(m).padStart(2,'0') + ':' +
    String(s).padStart(2,'0') + ' ' + ampm +
    " (<?php echo htmlspecialchars($timezone); ?>)";
}

// Start the ticking interval
tickClock();
setInterval(tickClock, 1000);
</script>
</body>
</html>
