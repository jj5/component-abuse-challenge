<?php declare(strict_types=1);

require_once __DIR__ . '/common.php';

main();

function main() {

  if ( ! file_exists( APP_STATE_PATH ) ) {

    $data = get_csv_data();

    set_json_data( $data );

  }

  $csv_file = get_csv( __DIR__ . '/dat' );

  if ( ! file_exists( $csv_file ) ) {

    echo "Please copy your CSV into the 'dat' subdirectory.";

    return;

  }

  render_head();

  echo "<table class='nice-table'>\n";

  $n = 0;

  process_csv( $csv_file, $n );

  echo "</table>\n";

  render_foot();

}

function process_csv( $csv_file, &$n ) {

  $path = $csv_file;

  if (!file_exists($path)) {
      throw new RuntimeException("File not found: $path");
  }

  if (($fh = fopen($path, 'r')) === false) {
      throw new RuntimeException("Unable to open file: $path");
  }

  $headers = fgetcsv($fh, 0, ',', '"', '\\'); // first line => headers
  if ($headers === false) {
      fclose($fh);
      throw new RuntimeException("Empty file or invalid CSV");
  }

  while (($row = fgetcsv($fh, 0, ',', '"', '\\')) !== false) {
      $assoc = array_combine($headers, $row);
      $n++;
      process_row($assoc, $n);
  }

  fclose($fh);

}

function process_row( array $row, $n ): void {

  $url = henc( $row[ 'URL' ] );
  $project = henc( $row[ 'Project Name' ] );

  echo "<tr>\n";
  echo "<td class='right'>$n</td>\n";
  echo "<td><a href=\"$url\">$project</a></td>\n";
  echo "</tr>\n";

}

function henc( $string ) { return htmlspecialchars( strval($string) ); }

function get_csv(string $dir): ?string {
    if (!is_dir($dir)) return null;
    // GLOB_BRACE matches both .csv and .CSV
    $files = glob(rtrim($dir, DIRECTORY_SEPARATOR) . '/*.{csv,CSV}', GLOB_BRACE);
    if (!$files) return null;
    // $files is sorted by filename; return the first match
    return $files[0];
}

function render_head() {
?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" lang="en" xml:lang="en">
<head>
  <title>Component Abuse Challenge</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
  <link href="/favicon.ico" rel="icon">
  <link
    rel="stylesheet"
    type="text/css"
    href="https://www.staticmagic.net/global/default.css?v=2025-08-27-223928">
  <script src="https://www.staticmagic.net/global/default.js?v=2025-08-27-223928"></script>

<style>

html {
  min-height: 101%;
}

</style>

<script>

"use strict";

window.addEventListener( 'load', handle_load );

function handle_load() {
  //console.log( 'hi' );
};

</script>

</head>
<body>
  <main>
    <h1>Component Abuse Challenge</h1>
    <p>This is for judging the <a href="https://hackaday.io/contest/204037-component-abuse-challenge">Component Abuse Challenge</a>.</p>

    <h2>Honorable Mention Categories</h2>
    <p><b>Bizarro World:</b> There is a duality in almost every component out there. Speakers are microphones, LEDs are light sensors, and peltier coolers generate electricity. Turn the parts upside down and show us what they can do.</p>
    <p><b>Side Effects:</b> Most of the time, you’re sad when a part’s spec varies with temperature. Turn those lemons into lemonade, or better yet, thermometers.</p>
    <p><b>Out of Spec:</b> How hard can you push that MOSFET before it lets go of the magic smoke? Show us your project dancing on the edge of the abyss and surviving.</p>
    <p><b>Junk Box Substitutions:</b> What you really needed was an igniter coil. You used an eighth-watt resistor, and got it hot enough to catch the rocket motor on fire. Share your parts-swapping exploits with us.</p>

    <h2>Submissions</h2>
    <p>Here are the list of submissions for the Component Abuse Challenge:</p>

<?php
}

function render_foot() {
?>
  </main>
</body>
</html>

<?php
}