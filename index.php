<?php
declare(strict_types=1);

const TEAMS = [
    'Bombus Arıları', 'cahiller', "Claude'un Askerleri", 'DİVALAR KOD YAZMAZ💅🏻🎀', 'Esecezzz', 'ezanvaktipro',
    'göçenler', 'Kodumun Kodu 💥', 'Lülülü', 'OrisMango', 'takım ismini giriniz', 'Talos', 'tepeyi deldiren okçular',
    'Terminatör', 'VantaForge', 'Yanlışlıkla Geldik', 'Yusuf-Levent-Miraç',
];

$adminKey = (string) getenv('ADMIN_KEY');
$dataDir = getenv('DATA_DIR') ?: __DIR__;
// The .php suffix and the exit guard keep the scores unreadable over HTTP even when stored next to this file.
$dataFile = $dataDir . '/puanlar.data.php';
const GUARD = "<?php exit; ?>\n";

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

/** Runs $change on the stored state under an exclusive lock and saves it. */
function withState(string $file, callable $change)
{
    $fp = @fopen($file, 'c+');
    if ($fp === false || !flock($fp, LOCK_EX)) {
        http_response_code(500);
        exit('Puan dosyası açılamadı: klasöre yazma izni verin.');
    }
    $raw = (string) stream_get_contents($fp);
    $state = $raw === '' ? ['open' => true, 'votes' => []] : json_decode(substr($raw, strlen(GUARD)), true);
    if (!is_array($state)) {
        http_response_code(500);
        exit('Puan dosyası bozuk.');
    }
    $before = $state;
    $result = $change($state);
    if ($raw === '' || $state !== $before) {
        $next = GUARD . json_encode($state);
        rewind($fp);
        if (!ftruncate($fp, 0) || fwrite($fp, $next) !== strlen($next) || !fflush($fp)) {
            http_response_code(500);
            exit('Puan kaydedilemedi: disk veya izin sorunu.');
        }
    }
    flock($fp, LOCK_UN);
    fclose($fp);
    return $result;
}

/** The team this browser already voted for, if that vote still exists. */
function votedTeam(array $state): ?int
{
    $parts = explode('.', (string) ($_COOKIE['oy'] ?? ''), 2);
    if (count($parts) !== 2 || !ctype_digit($parts[0])) return null;
    $vote = $state['votes'][(int) $parts[0]] ?? null;
    return $vote !== null && hash_equals($vote['t'], $parts[1]) ? (int) $parts[0] : null;
}

$isAdmin = $adminKey !== '' && isset($_GET['admin']) && is_string($_GET['admin']) && hash_equals($adminKey, $_GET['admin']);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($isAdmin) {
        withState($dataFile, function (array &$s) {
            if (isset($_POST['toggle'])) $s['open'] = !$s['open'];
            if (isset($_POST['delete']) && ctype_digit((string) $_POST['delete'])) unset($s['votes'][(int) $_POST['delete']]);
        });
        header('Location: ?admin=' . rawurlencode($adminKey), true, 303);
        exit;
    }
    $error = withState($dataFile, function (array &$s) {
        if (!$s['open']) return 'Puanlama kapalı.';
        if (votedTeam($s) !== null) return 'Bu cihazdan zaten puan verildi.';
        $me = $_POST['me'] ?? '';
        if (!is_string($me) || !ctype_digit($me) || !isset(TEAMS[(int) $me])) return 'Kendi takımını seç.';
        $me = (int) $me;
        if (isset($s['votes'][$me])) return 'Takımın zaten puan vermiş. Yanlışlık varsa organizatöre söyle.';
        $scores = [];
        foreach (TEAMS as $i => $name) {
            if ($i === $me) continue;
            $v = $_POST['s'][$i] ?? '';
            if (!in_array($v, ['1', '2', '3', '4', '5'], true)) return 'Puan verilmemiş takım var: ' . $name;
            $scores[$i] = (int) $v;
        }
        $token = bin2hex(random_bytes(16));
        $s['votes'][$me] = ['t' => $token, 's' => $scores];
        setcookie('oy', $me . '.' . $token, ['expires' => time() + 86400 * 7, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        return '';
    });
    if ($error === '') {
        header('Location: ?', true, 303);
        exit;
    }
}

$state = withState($dataFile, function (array &$s) { return $s; });
$mine = votedTeam($state);
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Code and Drink · Puanlama</title>
<style>
body{margin:0;background:#0b1229;color:#fff;font:16px/1.4 system-ui,sans-serif}
main{max-width:640px;margin:0 auto;padding:20px 16px 60px}
.card{background:#101b3a;border:1px solid #223056;border-radius:12px;padding:14px;margin:10px 0}
.card strong{display:block;margin-bottom:10px;overflow-wrap:anywhere}
.scores{display:grid;grid-template-columns:repeat(5,1fr);gap:8px}
.scores input{position:absolute;opacity:0}
.scores span{display:block;text-align:center;padding:12px 0;border-radius:8px;background:#1f2c4d;cursor:pointer;font-weight:700}
.scores input:checked+span{background:#e0407b}
.scores input:focus-visible+span{outline:2px solid #fff}
select,button{font:inherit;padding:12px;border-radius:8px;border:1px solid #33446e;background:#1f2c4d;color:#fff}
select,.send{width:100%}
.send{background:#e0407b;border:0;font-weight:700;cursor:pointer;margin-top:10px}
.error{background:#5c1830;padding:12px;border-radius:8px}
table{width:100%;border-collapse:collapse}
td,th{padding:10px 6px;border-bottom:1px solid #223056;text-align:left;overflow-wrap:anywhere}
</style>
</head>
<body>
<main>
<?php if ($isAdmin):
    $rows = [];
    foreach (TEAMS as $i => $name) {
        $got = [];
        foreach ($state['votes'] as $vote) if (isset($vote['s'][$i])) $got[] = $vote['s'][$i];
        $rows[] = ['name' => $name, 'count' => count($got), 'sum' => array_sum($got), 'avg' => $got ? array_sum($got) / count($got) : 0];
    }
    usort($rows, function ($a, $b) { return [$b['avg'], $b['sum']] <=> [$a['avg'], $a['sum']]; });
?>
  <h1>Sonuçlar</h1>
  <p><?= count($state['votes']) ?> / <?= count(TEAMS) ?> takım puan verdi · Puanlama <b><?= $state['open'] ? 'açık' : 'kapalı' ?></b></p>
  <form method="post"><button name="toggle" value="1"><?= $state['open'] ? 'Puanlamayı kapat' : 'Puanlamayı aç' ?></button>
    <a href="?admin=<?= h(rawurlencode($adminKey)) ?>" style="color:#fff;margin-left:12px">Yenile</a></form>
  <table>
    <tr><th>#</th><th>Takım</th><th>Ortalama</th><th>Toplam</th><th>Oy</th></tr>
    <?php foreach ($rows as $n => $r): ?>
    <tr><td><?= $n + 1 ?></td><td><?= h($r['name']) ?></td><td><b><?= number_format($r['avg'], 2) ?></b></td><td><?= $r['sum'] ?></td><td><?= $r['count'] ?></td></tr>
    <?php endforeach ?>
  </table>
  <h2>Puan veren takımlar</h2>
  <?php foreach ($state['votes'] as $i => $vote): ?>
    <form method="post" class="card" onsubmit="return confirm('Bu takımın puanları silinsin mi?')">
      <strong><?= h(TEAMS[$i]) ?></strong><button name="delete" value="<?= (int) $i ?>">Puanlarını sil</button>
    </form>
  <?php endforeach ?>
<?php elseif ($mine !== null): ?>
  <h1>Puanların kaydedildi ✅</h1>
  <p><b><?= h(TEAMS[$mine]) ?></b> adına puan verildi. Teşekkürler.</p>
<?php elseif (!$state['open']): ?>
  <h1>Puanlama kapalı</h1>
<?php else: ?>
  <h1>Takımları puanla</h1>
  <p>Her takıma 1-5 puan ver. Takım başına tek gönderim; sonradan değiştirilemez.</p>
  <?php if ($error !== ''): ?><p class="error"><?= h($error) ?></p><?php endif ?>
  <form method="post" id="form">
    <label for="me">Senin takımın</label>
    <select name="me" id="me" required>
      <option value="">Seç…</option>
      <?php foreach (TEAMS as $i => $name): ?><option value="<?= $i ?>"><?= h($name) ?></option><?php endforeach ?>
    </select>
    <?php foreach (TEAMS as $i => $name): ?>
    <fieldset class="card" data-team="<?= $i ?>" style="margin-inline:0">
      <strong><?= h($name) ?></strong>
      <div class="scores">
        <?php for ($v = 1; $v <= 5; $v++): ?><label><input type="radio" name="s[<?= $i ?>]" value="<?= $v ?>" required><span><?= $v ?></span></label><?php endfor ?>
      </div>
    </fieldset>
    <?php endforeach ?>
    <p id="left" aria-live="polite"></p>
    <button class="send">Puanları gönder</button>
  </form>
  <script>
  const form = document.getElementById('form'), me = document.getElementById('me'), key = 'puan-taslak';
  const cards = [...form.querySelectorAll('[data-team]')];
  // Scores survive a refresh or a closed tab until they are sent.
  let draft = {};
  try { draft = JSON.parse(localStorage.getItem(key)) || {}; } catch {}
  for (const [name, value] of Object.entries(draft)) {
    if (name === 'me') me.value = value;
    else { const input = form.querySelector(`input[name="${name}"][value="${value}"]`); if (input) input.checked = true; }
  }
  function update() {
    let left = 0;
    for (const card of cards) {
      const own = card.dataset.team === me.value;
      card.hidden = own; card.disabled = own;
      if (!own && !card.querySelector('input:checked')) left++;
    }
    document.getElementById('left').textContent = left ? `${left} takım puan bekliyor.` : 'Hepsi puanlandı.';
  }
  form.addEventListener('change', () => {
    try { localStorage.setItem(key, JSON.stringify(Object.fromEntries(new FormData(form)))); } catch {}
    update();
  });
  form.addEventListener('submit', (event) => {
    if (!confirm(`“${me.selectedOptions[0].text}” adına gönderilsin mi? Değiştirilemez.`)) event.preventDefault();
  });
  update();
  </script>
<?php endif ?>
</main>
</body>
</html>
