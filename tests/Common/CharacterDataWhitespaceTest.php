<?php

namespace DedexBundle\Tests\Common;

use DedexBundle\Controller\ErnParserController;
use DedexBundle\Simplifiers\SimpleAlbum;
use PHPUnit\Framework\TestCase;

class CharacterDataWhitespaceTest extends TestCase {

  public function testWhitespaceAfterEntityIsPreservedInReleaseTitle() {
    $sample = 'tests/Ern382/samples/ern382_album_without_track_releases.xml';
    $xml = file_get_contents($sample);
    $this->assertIsString($xml);

    $xml = preg_replace_callback(
      '~(<ReferenceTitle><TitleText>)Example Album(</TitleText></ReferenceTitle>)~',
      fn($match) => $match[1] . ' L’été &amp; 西岸 2 ' . $match[2],
      $xml,
      1,
      $replacements
    );
    $this->assertSame(1, $replacements);

    $temporaryFile = tempnam(sys_get_temp_dir(), 'dedex-title-');
    $this->assertNotFalse($temporaryFile);
    try {
      $this->assertNotFalse(file_put_contents($temporaryFile, $xml));
      $parser = new ErnParserController();
      $parser->setXsdValidation(false);
      $ern = $parser->parse($temporaryFile);
      $album = new SimpleAlbum($ern, $parser->getVersion());

      $this->assertSame('L’été & 西岸 2', $album->getTitle());
    } finally {
      unlink($temporaryFile);
    }
  }
}
