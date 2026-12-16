<?php
namespace Stack\Tests;

// MediaStorage.php and GCSTestHelpers.php load first (alphabetical order).
/**
 * Runs the media storage tests with the media:// stream wrapper backed by
 * Google Cloud Storage instead of the local filesystem.
 *
 * @group gcs
 */
class MediaStorageGCSTest extends MediaStorageTest
{
    use GCSTestHelpers;

    public function setUp(): void
    {
        $this->useGCSForMedia($this->newGCSBlobStore());

        parent::setUp();
    }

    public function tearDown(): void
    {
        $this->restoreLocalMedia();
        $this->removeGCSPrefix();
        parent::tearDown();
    }
}
