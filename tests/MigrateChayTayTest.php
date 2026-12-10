<?php
/**
 * Test MIGRATION CHỈ CHẠY TAY + ROLLBACK THEO TÊN (10/12/2026).
 *
 * Chạy:  C:\xampp\php\php.exe tests\MigrateChayTayTest.php
 *
 * VÌ SAO CẦN: anh chuyển sang tên miền etek.ai.vn. Hai migration:
 *   - 000131 khai thêm tên (chỉ thêm) — chạy TRƯỚC khi kéo code, như mọi đợt;
 *   - 000132 đổi tên CHÍNH sang <mã>.etek.ai.vn — chỉ được chạy SAU KHI
 *     https://<mã>.etek.ai.vn đã có ổ khoá.
 * Nhưng `migrate.php` chạy MỌI migration đang chờ một lượt: lấy file về là
 * 000132 chạy luôn cùng 000131, tên chính đổi sang địa chỉ chưa có chứng chỉ.
 * Và `rollback` gỡ cả batch — gỡ 000132 mà kéo theo 000123→000131 là code mới
 * mất cột, sập màn hình.
 *
 * NÊN: migration khai `$chiChayTay = true` thì `migrate.php` BỎ QUA (vẫn ở trạng
 * thái chờ, nhắc lệnh chạy); `migrate.php chay 000132` chạy riêng nó; và
 * `migrate.php rollback 000132` gỡ riêng nó, bất kể batch.
 *
 * SQLite in-memory, migration giả trong thư mục tạm — như MigratorTest.
 */

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/_FakeConnection.php';
require_once __DIR__ . '/../core/QueryBuilder.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Migration.php';
require_once __DIR__ . '/../core/Migrator.php';

use App\core\Database;
use App\core\Migrator;

echo "PHP " . PHP_VERSION . " | sqlite in-memory\n";

$dir = sys_get_temp_dir() . '/mig_tay_' . getmypid();
@mkdir($dir, 0777, true);
register_shutdown_function(function() use ($dir){
    foreach ((array) glob($dir . '/*.php') as $f) @unlink($f);
    @rmdir($dir);
});

function viet($dir, $name, $up, $down, $tay = false){
    $php = "<?php\nuse App\\core\\Migration;\nreturn new class extends Migration {\n";
    if ($tay){
        $php .= "    public \$chiChayTay = true;\n    public \$dangChayTay = false;\n";
        $php .= "    public function up(){ if (!\$this->dangChayTay) throw new \\RuntimeException('chi chay tay'); \$this->run(\"$up\"); }\n";
    } else {
        $php .= "    public function up(){ \$this->run(\"$up\"); }\n";
    }
    $php .= "    public function down(){ \$this->run(\"$down\"); }\n};\n";
    file_put_contents($dir . '/' . $name . '.php', $php);
}

function bang($db){
    return array_column($db->getRaw("SELECT name FROM sqlite_master WHERE type='table'"), 'name');
}

viet($dir, '2026_01_01_000001_a', 'CREATE TABLE a (id INTEGER)', 'DROP TABLE a');
viet($dir, '2026_01_01_000002_b_tay', 'CREATE TABLE b (id INTEGER)', 'DROP TABLE b', true);
viet($dir, '2026_01_01_000003_c', 'CREATE TABLE c (id INTEGER)', 'DROP TABLE c');

$db  = new Database();
$mig = new Migrator($db, $dir);

// ================================================================
section('migrate.php (up) bo qua migration chi chay tay');

$loi = '';
try { $n = $mig->up(); } catch (\Throwable $e){ $loi = $e->getMessage(); $n = -1; }
ok($loi === '', 'up() khong vo vi migration chay tay', $loi);
ok($n === 2, 'Chay 2 migration thuong, bo qua 1 migration chay tay', "n=$n");
ok(in_array('a', bang($db), true) && in_array('c', bang($db), true), 'Bang a, c da tao');
ok(!in_array('b', bang($db), true), 'Bang b (migration chay tay) CHUA tao');
ok(in_array('2026_01_01_000002_b_tay', $mig->pending(), true), 'Migration chay tay van o trang thai CHO');
$ra = implode("\n", $mig->output());
ok(stripos($ra, 'chay tay') !== false && strpos($ra, 'migrate.php chay 000002') !== false,
   'Bao ra la da bo qua + nhac dung lenh chay', $ra);

$n2 = $mig->up();
ok($n2 === 0, 'Chay lai up(): van khong dung toi migration chay tay', "n=$n2");

// ================================================================
section('status danh dau migration chay tay');

$mig2 = new Migrator($db, $dir);
$mig2->status();
$st = implode("\n", $mig2->output());
ok(preg_match('~CHAY TAY.*000002_b_tay~', $st) === 1, 'status ghi [CHAY TAY] canh ten file', $st);

// ================================================================
section('migrate.php chay <so>: chay rieng mot migration, batch rieng');

$mig3 = new Migrator($db, $dir);
$loi = '';
try { $c = $mig3->chay('000002'); } catch (\Throwable $e){ $loi = $e->getMessage(); $c = -1; }
ok($loi === '', 'chay(000002) khong loi', $loi);
ok($c === 1, 'chay() chay dung 1 migration', "c=$c");
ok(in_array('b', bang($db), true), 'Bang b da tao (migration duoc danh dau dang chay tay)');
ok(!in_array('2026_01_01_000002_b_tay', $mig3->pending(), true), 'Khong con cho');
$batchB = (int) $db->firstRaw("SELECT batch FROM migrations WHERE migration = '2026_01_01_000002_b_tay'")['batch'];
$batchA = (int) $db->firstRaw("SELECT batch FROM migrations WHERE migration = '2026_01_01_000001_a'")['batch'];
ok($batchB > $batchA, 'Batch rieng (sau batch cua a, c)', "a=$batchA b=$batchB");

$c2 = (new Migrator($db, $dir))->chay('000002');
ok($c2 === 0, 'chay lai migration da chay: khong lam gi', "c=$c2");

$loi = '';
try { (new Migrator($db, $dir))->chay('999999'); } catch (\Throwable $e){ $loi = $e->getMessage(); }
ok($loi !== '', 'chay so khong co: bao loi ro', $loi);
$loi = '';
try { (new Migrator($db, $dir))->chay(''); } catch (\Throwable $e){ $loi = $e->getMessage(); }
ok($loi !== '', 'chay khong ghi so: bao loi', $loi);

// ================================================================
section('rollback <so>: go rieng mot migration, bat ke batch');

viet($dir, '2026_01_01_000004_d', 'CREATE TABLE d (id INTEGER)', 'DROP TABLE d');
(new Migrator($db, $dir))->up();                 // batch moi, sau batch cua b
ok(in_array('d', bang($db), true), 'Bang d da tao o batch sau cung');

$mig4 = new Migrator($db, $dir);
$loi = '';
try { $r = $mig4->rollback('000002'); } catch (\Throwable $e){ $loi = $e->getMessage(); $r = -1; }
ok($loi === '', 'rollback(000002) khong loi', $loi);
ok($r === 1, 'Go dung 1 migration', "r=$r");
ok(!in_array('b', bang($db), true), 'Bang b da go');
ok(in_array('d', bang($db), true) && in_array('a', bang($db), true) && in_array('c', bang($db), true),
   'Bang cua migration khac KHONG bi dung toi (ke ca batch sau cung)');
ok(in_array('2026_01_01_000002_b_tay', $mig4->pending(), true), 'Migration 000002 quay ve CHO');

$loi = '';
try { (new Migrator($db, $dir))->rollback('000002'); } catch (\Throwable $e){ $loi = $e->getMessage(); }
ok($loi !== '', 'rollback migration chua chay: bao loi ro, khong lam gi', $loi);

$r2 = (new Migrator($db, $dir))->rollback();
ok($r2 === 1 && !in_array('d', bang($db), true), 'rollback() khong ghi so: van go batch gan nhat nhu cu', "r=$r2");

// ================================================================
section('Migration that 000132 khai chi chay tay');

$f = glob(__DIR__ . '/../database/migrations/*_000132_*.php');
ok(count($f) === 1, 'Co dung 1 file migration 000132', json_encode($f));
if (count($f) === 1){
    $m = require $f[0];
    ok(!empty($m->chiChayTay), '000132 khai $chiChayTay = true -> migrate.php khong tu chay');
    $m->setDb($db);
    $loi = '';
    ob_start(); try { $m->up(); } catch (\Throwable $e){ $loi = $e->getMessage(); } ob_end_clean();
    ok($loi !== '' && strpos($loi, 'chay 000132') !== false,
       '000132 goi up() ma khong qua `migrate.php chay` (vd. trinh chay cu) -> nem loi, khong doi gi', $loi);
}

// ================================================================
section('migrate.php co lenh chay + rollback <so>');

$cli = codeOnly(__DIR__ . '/../migrate.php');
ok(strpos($cli, "'chay'") !== false && strpos($cli, '->chay(') !== false, 'migrate.php co lenh `chay`');
ok(strpos($cli, '->rollback($arg)') !== false, 'migrate.php truyen so migration cho rollback');

exit(summary());
