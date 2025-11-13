<?php

require_once __DIR__ . '/../common.php';

function main() {

  if ( ! file_exists( APP_STATE_PATH ) ) {

    $data = get_csv_data();

    set_json_data( $data );

  }

  // Otherwise render the page and load existing data
  $rows = [];
  if (is_file(APP_STATE_PATH)) {
      $text = file_get_contents(APP_STATE_PATH);
      $maybe = json_decode($text, true);
      if (is_array($maybe)) {
          $rows = $maybe;
      }
  }

  for ( $i = 0; $i < count($rows); $i++ ) {

    $row = $rows[$i];

    $url = isset($row['url']) ? trim((string)$row['url']) : '';

    if ($url === '') {
        continue;
    }

    // 2025-08-31 jj5 - ignore this project, the View Count is not available
    if ( $url === 'https://hackaday.io/project/203845' ) { continue; }

    // Fetch stats from Hackaday.io
    // This is a bit slow, so only do it if we don't already have stats
    if ( $row['views'] === '' || $row['comments'] === '' || $row['followers'] === '' || $row['likes'] === '' ) {
        $stats = get_hackaday_io_stats( $url );
        $rows[$i] = array_merge( $rows[$i], $stats );
        // Slight delay to avoid hammering the server
        usleep(200000); // 200ms
    }
  }
}

main();
