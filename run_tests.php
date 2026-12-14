<?php
declare(strict_types=1);
/**
 * Automated tests for the pure validation code (no database needed).
 * Run from the project folder:   php tests/run_tests.php
 */
require dirname(__DIR__) . '/src/validate.php';

$pass = 0; $fail = 0;
function t(string $name, bool $ok): void
{
    global $pass, $fail;
    echo ($ok ? "  PASS  " : "  FAIL  ") . $name . "\n";
    $ok ? $pass++ : $fail++;
}
function tmp(string $ext = 'bin'): string
{
    return sys_get_temp_dir() . '/vp_' . bin2hex(random_bytes(4)) . '.' . $ext;
}

echo "clean_name\n";
t('normal name',                 clean_name('Asha Patel') === 'Asha Patel');
t('trims and collapses spaces',  clean_name("  Asha   Patel ") === 'Asha Patel');
t('empty rejected',              clean_name('   ') === null);
t('61 chars rejected',           clean_name(str_repeat('a', 61)) === null);
t('60 chars accepted',           clean_name(str_repeat('a', 60)) !== null);
t('html angle brackets rejected',clean_name('<script>x</script>') === null);
t('unicode accepted',            clean_name('Vikas રાઠોડ') === 'Vikas રાઠોડ');

echo "check_image_file\n";
$jpg = tmp('jpg'); $im = imagecreatetruecolor(400, 300); imagejpeg($im, $jpg);
$r = check_image_file($jpg, 5 * 1048576);
t('valid jpeg accepted',         $r['ok'] && $r['mime'] === 'image/jpeg' && $r['width'] === 400);

$png = tmp('png'); imagepng($im, $png);
t('valid png accepted',          check_image_file($png, 5 * 1048576)['ok']);

$fake = tmp('jpg'); file_put_contents($fake, "<?php echo 'hacked'; ?>");
t('php file renamed .jpg rejected', !check_image_file($fake, 5 * 1048576)['ok']);

$gif = tmp('jpg'); $g = imagecreate(10, 10); imagecolorallocate($g, 0, 0, 0); imagegif($g, $gif);
t('gif (not allowed) rejected',  !check_image_file($gif, 5 * 1048576)['ok']);

t('too large rejected',          !check_image_file($jpg, 100)['ok']);

$empty = tmp('jpg'); touch($empty);
t('empty file rejected',         !check_image_file($empty, 5 * 1048576)['ok']);

t('pixel bomb rejected (limit 1000 px)', !check_image_file($jpg, 5 * 1048576, 1000)['ok']);
t('missing file rejected',       !check_image_file('/no/such/file.jpg', 5 * 1048576)['ok']);

echo "process_image\n";
$big = imagecreatetruecolor(4000, 2000); $bigPath = tmp('jpg'); imagejpeg($big, $bigPath);
$out = tmp('jpg');
$res = process_image($bigPath, 'image/jpeg', $out);
t('resized to max 1920 wide',    $res !== null && $res['width'] === 1920 && $res['height'] === 960);
t('output is a jpeg',            (new finfo(FILEINFO_MIME_TYPE))->file($out) === 'image/jpeg');
t('small image is not enlarged', process_image($jpg, 'image/jpeg', tmp('jpg'))['width'] === 400);
t('png converted to jpeg',       process_image($png, 'image/png', $o2 = tmp('jpg')) !== null && (new finfo(FILEINFO_MIME_TYPE))->file($o2) === 'image/jpeg');
t('garbage data returns null',   process_image($fake, 'image/jpeg', tmp('jpg')) === null);

foreach ([$jpg, $png, $fake, $gif, $empty, $bigPath, $out, $o2] as $f) { @unlink($f); }

echo "\n$pass passed, $fail failed\n";
exit($fail === 0 ? 0 : 1);
