<?php

namespace DedexBundle\Tests\Common;

use DedexBundle\Controller\ErnParserController;
use DedexBundle\Simplifiers\SimpleAlbum;
use PHPUnit\Framework\TestCase;

class OptionalDealListTest extends TestCase {

  /**
   * @dataProvider samplesWithoutDeals
   */
  public function testAlbumWithoutDealsRemainsATakedown(string $sample, string $version, int $trackCount, bool $keepEmptyDealList) {
    $xml = file_get_contents($sample);
    $this->assertIsString($xml);

    $replacement = $keepEmptyDealList ? "<DealList/>" : "";
    $xml = preg_replace("~<DealList\\b[^>]*>.*?</DealList>~s", $replacement, $xml, 1, $removed);
    $this->assertSame(1, $removed, "The fixture must contain a DealList");

    $temporaryFile = tempnam(sys_get_temp_dir(), "dedex-no-deals-");
    $this->assertNotFalse($temporaryFile);

    try {
      $this->assertNotFalse(file_put_contents($temporaryFile, $xml));
      set_error_handler(function ($number, $message, $file, $line) {
        if (!(error_reporting() & $number)) {
          return false;
        }
        throw new \ErrorException($message, 0, $number, $file, $line);
      });
      try {
        $parser = new ErnParserController();
        $parser->setXsdValidation(true);
        $ern = $parser->parse($temporaryFile);

        $this->assertSame($version, $parser->getVersion());
        $album = new SimpleAlbum($ern, $parser->getVersion());
        $this->assertSame($trackCount, array_sum(array_map("count", $album->getTracksPerCd())));
        $this->assertNull($album->getDeal());
        $this->assertTrue($album->isTakedown());
      } finally {
        restore_error_handler();
      }
    } finally {
      unlink($temporaryFile);
    }
  }

  public static function samplesWithoutDeals(): array {
    return [
      "ERN 3.8.1 without DealList" => ["tests/Ern381/samples/ern381_audio_album.xml", "381", 3, false],
      "ERN 3.8.2 without DealList" => ["tests/Ern382/samples/ern382_album_without_track_releases.xml", "382", 1, false],
      "ERN 4.1.1 without DealList" => ["tests/Ern411/samples/ern411.xml", "411", 21, false],
      "ERN 4.3.2 without DealList" => ["tests/Ern432/samples/ern432_brand_id.xml", "432", 2, false],
      "ERN 3.8.1 with empty DealList" => ["tests/Ern381/samples/ern381_audio_album.xml", "381", 3, true],
      "ERN 3.8.2 with empty DealList" => ["tests/Ern382/samples/ern382_album_without_track_releases.xml", "382", 1, true],
    ];
  }
}
