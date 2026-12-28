<?php

namespace DedexBundle\Tests\Common;

use DateTime;
use DedexBundle\Controller\ErnParserController;
use DedexBundle\Exception\XmlParseException;
use PHPUnit\Framework\TestCase;

class DateParsingTest extends TestCase {

  public function testEmptyDateTimeElementsStayNull() {
    $message = $this->parseMessage(
      '<ern:NewReleaseMessage xmlns:ern="http://ddex.net/xml/ern/382">'
      . '<MessageHeader><MessageId>date-test</MessageId>'
      . '<MessageCreatedDateTime></MessageCreatedDateTime></MessageHeader>'
      . '<DealList><ReleaseDeal><Deal><DealTerms><ValidityPeriod>'
      . '<StartDateTime></StartDateTime><EndDate>2021-09-29</EndDate>'
      . '</ValidityPeriod></DealTerms></Deal></ReleaseDeal></DealList>'
      . '</ern:NewReleaseMessage>'
    );

    $this->assertNull($message->getMessageHeader()->getMessageCreatedDateTime());
    $period = $message->getDealList()->getReleaseDeal()[0]
      ->getDeal()[0]->getDealTerms()->getValidityPeriod()[0];
    $this->assertNull($period->getStartDateTime());
    $this->assertSame('2021-09-29', $period->getEndDate()->value());
  }

  public function testFractionalSecondsWithNegativeOffsetAreParsed() {
    $message = $this->parseMessage(
      '<ern:NewReleaseMessage xmlns:ern="http://ddex.net/xml/ern/382">'
      . '<MessageHeader><MessageCreatedDateTime>'
      . '2021-09-29T06:38:37.123-04:00'
      . '</MessageCreatedDateTime></MessageHeader>'
      . '</ern:NewReleaseMessage>'
    );

    $created = $message->getMessageHeader()->getMessageCreatedDateTime();
    $this->assertInstanceOf(DateTime::class, $created);
    $this->assertSame('2021-09-29T06:38:37.123000-04:00', $created->format('Y-m-d\\TH:i:s.uP'));
  }

  public function testDateOnlyValueParsesAtMidnight() {
    $message = $this->parseMessage(
      '<ern:NewReleaseMessage xmlns:ern="http://ddex.net/xml/ern/382">'
      . '<MessageHeader><MessageCreatedDateTime>2021-09-29</MessageCreatedDateTime></MessageHeader>'
      . '</ern:NewReleaseMessage>'
    );

    $created = $message->getMessageHeader()->getMessageCreatedDateTime();
    $this->assertInstanceOf(DateTime::class, $created);
    $this->assertSame('2021-09-29 00:00:00', $created->format('Y-m-d H:i:s'));
  }

  public function testYearOnlyResourceReleaseDateRemainsAString() {
    $message = $this->parseMessage(
      '<ern:NewReleaseMessage xmlns:ern="http://ddex.net/xml/ern/382">'
      . '<ResourceList><SoundRecording><SoundRecordingDetailsByTerritory>'
      . '<TerritoryCode>Worldwide</TerritoryCode><ResourceReleaseDate>2011</ResourceReleaseDate>'
      . '</SoundRecordingDetailsByTerritory></SoundRecording></ResourceList>'
      . '</ern:NewReleaseMessage>'
    );

    $releaseDate = $message->getResourceList()->getSoundRecording()[0]
      ->getSoundRecordingDetailsByTerritory()[0]->getResourceReleaseDate();
    $this->assertSame('2011', $releaseDate->value());
  }

  public function testRelativeAndInvalidCalendarDateValuesAreRejected() {
    foreach (['tomorrow', '2026-02-30'] as $value) {
      $thrown = false;
      try {
        $this->parseMessage(
          '<ern:NewReleaseMessage xmlns:ern="http://ddex.net/xml/ern/382">'
          . '<MessageHeader><MessageCreatedDateTime>' . $value
          . '</MessageCreatedDateTime></MessageHeader></ern:NewReleaseMessage>'
        );
      } catch (XmlParseException $e) {
        $thrown = true;
      }
      $this->assertTrue($thrown);
    }
  }

  private function parseMessage(string $body) {
    $path = tempnam(sys_get_temp_dir(), 'dedex-date-');
    $this->assertIsString($path);

    try {
      $this->assertNotFalse(file_put_contents($path, $body));
      $parser = new ErnParserController();
      $parser->setXsdValidation(false);
      $parser->setThrowOnRuleError(false);
      return $parser->parse($path);
    } finally {
      unlink($path);
    }
  }
}
