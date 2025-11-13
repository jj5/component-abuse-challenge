<?php

define( 'APP_PATH_BASE', realpath( __DIR__ . '/' ) );
define( 'APP_PATH_ETC', APP_PATH_BASE . '/etc' );
define( 'APP_PATH_DAT', APP_PATH_BASE . '/dat' );
define( 'APP_STATE_PATH', APP_PATH_ETC . '/state.json' );
define( 'DATA_FILE', __DIR__ . '/etc/state.json' );

define( 'APP_FIELD_ID', 'ID' );
define( 'APP_FIELD_URL', 'URL' );
define( 'APP_FIELD_PROJECT_NAME', 'Project Name' );
define( 'APP_FIELD_RANK', 'Rank top 10 (1 is best)' );
define( 'APP_FIELD_NOTES', 'Notes' );

define( 'APP_FIELD_BIZARRO_WORLD', 'Bizarro World' );
define( 'APP_FIELD_SIDE_EFFECTS', 'Side Effects' );
define( 'APP_FIELD_OUT_OF_SPEC', 'Out of Spec' );
define( 'APP_FIELD_JUNK_BOX_SUBSTITUTIONS', 'Junk Box Substitutions' );

define( 'APP_FIELD_VIEWS', 'Views' );
define( 'APP_FIELD_COMMENTS', 'Comments' );
define( 'APP_FIELD_FOLLOWERS', 'Followers' );
define( 'APP_FIELD_LIKES', 'Likes' );
define( 'APP_FIELD_HAS_SCHEMATICS', 'Has Schematics?' );

define( 'APP_INPUT_ID', 'id' );
define( 'APP_INPUT_URL', 'url' );
define( 'APP_INPUT_PROJECT_NAME', 'project_name' );
define( 'APP_INPUT_RANK', 'rank' );

define( 'APP_INPUT_BIZARRO_WORLD', 'bizarro_world' );
define( 'APP_INPUT_SIDE_EFFECTS', 'side_effects' );
define( 'APP_INPUT_OUT_OF_SPEC', 'out_of_spec' );
define( 'APP_INPUT_JUNK_BOX_SUBSTITUTIONS', 'junk_box_substitutions' );

define( 'APP_INPUT_NOTES', 'notes' );
define( 'APP_INPUT_VIEWS', 'views' );
define( 'APP_INPUT_COMMENTS', 'comments' );
define( 'APP_INPUT_FOLLOWERS', 'followers' );
define( 'APP_INPUT_LIKES', 'likes' );
define( 'APP_INPUT_HAS_SCHEMATICS', 'has_schematics' );
define( 'APP_INPUT_HAS_CODE', 'has_code' );

$input_map = [
  APP_INPUT_ID => APP_FIELD_ID,
  APP_INPUT_URL => APP_FIELD_URL,
  APP_INPUT_PROJECT_NAME => APP_FIELD_PROJECT_NAME,
  APP_INPUT_RANK => APP_FIELD_RANK,

  APP_INPUT_BIZARRO_WORLD => APP_FIELD_BIZARRO_WORLD,
  APP_INPUT_SIDE_EFFECTS => APP_FIELD_SIDE_EFFECTS,
  APP_INPUT_OUT_OF_SPEC => APP_FIELD_OUT_OF_SPEC,
  APP_INPUT_JUNK_BOX_SUBSTITUTIONS => APP_FIELD_JUNK_BOX_SUBSTITUTIONS,

  APP_INPUT_NOTES => APP_FIELD_NOTES,
];

/** 2025-08-31 jj5 - SEE: https://chatgpt.com/share/68b3d54b-98c4-8006-b1bc-f21d139c4737
 *
 * Parse shorthand numbers like "3.7k", "1.2M", "2b" into an integer.
 *
 * @param string $s           Input string (e.g. "3.7k", "1,234", "5M")
 * @param bool   $binary      If true, use binary multipliers (k=1024). Default false (k=1000).
 * @param bool   $returnFloat If true return float instead of int. Default false.
 * @return int|float|null     Parsed number, or null if can't parse.
 */
function parse_shorthand_number($s, $binary = false, $returnFloat = false) {
    if (!is_string($s)) return '';
    $s = trim($s);
    if ($s === '') return '';

    // normalize: remove commas/spaces, lowercase
    $clean = strtolower(str_replace([',', ' '], ['', ''], $s));

    // match optional sign, integer or decimal, optional suffix (k,m,g,t,b)
    if (!preg_match('/^([+-]?\d+(\.\d+)?)([kmg t b])?$/i', $clean)) {
        // attempt with only letters stripped at end (e.g. "3.7k views")
        if (preg_match('/^([+-]?\d+(\.\d+)?)([a-z]+).*$/i', $clean, $m2)) {
            $clean = $m2[1] . $m2[3]; // fall through to parse
        } else {
            // final fallback: if it's plain numeric
            if (is_numeric($clean)) {
                return $returnFloat ? (float)$clean : (int) round((float)$clean);
            }
            return null;
        }
    }

    // extract again in a robust way
    if (preg_match('/^([+-]?\d+(\.\d+)?)([kmgtb])?$/i', $clean, $m)) {
        $num = (float)$m[1];
        $suffix = isset($m[3]) ? strtolower($m[3]) : '';

        $mapDecimal = [
            'k' => 1_000,
            'm' => 1_000_000,
            'g' => 1_000_000_000,
            'b' => 1_000_000_000, // "b" as billion
            't' => 1_000_000_000_000,
        ];
        $mapBinary = [
            'k' => 1024,
            'm' => 1024 * 1024,
            'g' => 1024 * 1024 * 1024,
            'b' => 1024 * 1024 * 1024, // treat b ~ G in binary mode
            't' => 1024 * 1024 * 1024 * 1024,
        ];

        $mult = 1;
        if ($suffix !== '') {
            $mult = $binary ? ($mapBinary[$suffix] ?? 1) : ($mapDecimal[$suffix] ?? 1);
        }

        $value = $num * $mult;
        return $returnFloat ? $value : (int) round($value);
    }

    return null;
}

function get_hackaday_io_stats( $url ) {

  if ( strpos( $url, 'https://hackaday.io' ) !== 0 ) {

    error_log( "Invalid Hackaday.io URL: $url" );

    return [
        'views' => -1,
        'comments' => -1,
        'followers' => -1,
        'likes' => -1,
    ];

  }

  error_log( "Fetching stats from: $url" );

  $userAgent = 'Mozilla/5.0 (X11; Linux x86_64; rv:142.0) Gecko/20100101 Firefox/142.0';

  // Build stream context with custom header
  $opts = [
      'http' => [
          'method'  => "GET",
          'header'  => "User-Agent: $userAgent\r\n" .
                      "Accept: text/html,application/xhtml+xml,application/xml;q=0.9\r\n",
          'timeout' => 10, // seconds
          'ignore_errors' => true // fetch content even on 4xx/5xx to read response body
      ],
      'ssl' => [
          'verify_peer' => true,
          'verify_peer_name' => true
      ]
  ];

  $context = stream_context_create($opts);

  $html = @file_get_contents($url, false, $context);

  if ($html === false) {
    // get last warning (if any)
    $err = error_get_last();
    die( "Error fetching page: " . ($err['message'] ?? 'unknown') . PHP_EOL );
  }

  preg_match( '|<span title="View Count">(.*)</span>|', $html, $matches );

  $views = $matches[1] ?? '';

  preg_match( '|<span title="Comments">(.*)</span>|', $html, $matches );

  $comments = $matches[1] ?? '';

  preg_match( '|<span title="Followers">(.*)</span>|', $html, $matches );

  $followers = $matches[1] ?? '';

  preg_match( '|<span title="Likes">(.*)</span>|', $html, $matches );

  $likes = $matches[1] ?? '';

  if ( $views === '' ) {

    return [
        'views' => -1,
        'comments' => -1,
        'followers' => -1,
        'likes' => -1,
    ];

  }

  return [
      'views' => parse_shorthand_number( $views ),
      'comments' => parse_shorthand_number( $comments ),
      'followers' => parse_shorthand_number( $followers ),
      'likes' => parse_shorthand_number( $likes ),
  ];

}

function get_json_data() {

  if ( file_exists( APP_STATE_PATH ) ) {

    $json = file_get_contents( APP_STATE_PATH );

    return json_decode( $json, true ) ?? [];

  }

  return get_csv_data();

}

function set_json_data( array $data ): void {

  $json = json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );

  file_put_contents( APP_STATE_PATH, $json );

}

function get_csv_data() {

  $path = get_csv( APP_PATH_DAT );

  if ( ! file_exists( $path ) ) { app_fail( "File not found: $path" ); }

  if ( ( $handle = fopen( $path, 'r' ) ) === false ) { app_fail( "Unable to open file: $path" ); }

  // 2025-08-30 jj5 - NOTE: first line contains headers...
  //

  $headers = fgetcsv( $handle, 0, ',', '"', '\\' );

  if ( $headers === false ) { app_fail( "Empty file or invalid CSV: $path", $handle ); }

  $result = [];
  $id = 0;

  while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
    $assoc = array_combine($headers, $row);
    $id++;

    $row = [
      APP_INPUT_ID => $id,
      APP_INPUT_URL => $assoc[ APP_FIELD_URL ],
      APP_INPUT_PROJECT_NAME => $assoc[ APP_FIELD_PROJECT_NAME ],
      APP_INPUT_RANK => 100 + $id,
      APP_INPUT_BIZARRO_WORLD => $assoc[ APP_FIELD_BIZARRO_WORLD ] ?? '',
      APP_INPUT_SIDE_EFFECTS => $assoc[ APP_FIELD_SIDE_EFFECTS ] ?? '',
      APP_INPUT_OUT_OF_SPEC => $assoc[ APP_FIELD_OUT_OF_SPEC ] ?? '',
      APP_INPUT_JUNK_BOX_SUBSTITUTIONS => $assoc[ APP_FIELD_JUNK_BOX_SUBSTITUTIONS ] ?? '',
      APP_INPUT_NOTES => $assoc[ APP_FIELD_NOTES ] ?? '',
      APP_INPUT_VIEWS => '',
      APP_INPUT_COMMENTS => '',
      APP_INPUT_FOLLOWERS => '',
      APP_INPUT_LIKES => '',
      APP_INPUT_HAS_SCHEMATICS => '',
      APP_INPUT_HAS_CODE => '',
    ];

    $result[] = $row;

  }

  fclose( $handle );

  return $result;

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
