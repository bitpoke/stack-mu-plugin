<?php
namespace Stack\Tests;

// Test files load in alphabetical order, so GCSTestHelpers.php is already loaded.
use Stack\BlobStore\Exceptions\NotFound;

/**
 * @group gcs
 */
class GoogleCloudStorageTest extends \WP_UnitTestCase
{
    use GCSTestHelpers;

    private $store = null;

    public function setUp(): void
    {
        parent::setUp();
        $this->store = $this->newGCSBlobStore();
    }

    public function tearDown(): void
    {
        $this->restoreLocalMedia();
        $this->removeGCSPrefix();
        parent::tearDown();
    }

    public function testSetAndGet()
    {
        $this->store->set('a/b/hello.txt', 'hello world');
        $this->assertSame('hello world', $this->store->get('a/b/hello.txt'));
    }

    public function testBinaryContentRoundTrips()
    {
        $content = file_get_contents(DIR_TESTDATA . '/images/canola.jpg');
        $this->store->set('canola.jpg', $content);
        $this->assertSame($content, $this->store->get('canola.jpg'));
    }

    public function testSetOverwrites()
    {
        $this->store->set('file.txt', 'one');
        $this->store->set('file.txt', 'two');
        $this->assertSame('two', $this->store->get('file.txt'));
    }

    public function testGetMeta()
    {
        $this->store->set('meta.txt', '12345');
        $meta = $this->store->getMeta('meta.txt');
        $this->assertEquals(5, $meta['size']);
        $this->assertEqualsWithDelta(time(), $meta['mtime'], 300);
        $this->assertEqualsWithDelta(time(), $meta['ctime'], 300);
    }

    public function testObjectsAreStoredUnderPrefix()
    {
        $this->store->set('nested/file.txt', 'x');
        $client = new \Google\Cloud\Storage\StorageClient();
        $object = $client->bucket($this->gcsBucket())
            ->object(ltrim($this->gcsPrefix, '/') . '/nested/file.txt');
        $this->assertTrue($object->exists());
    }

    public function testRemove()
    {
        $this->store->set('gone.txt', 'x');
        $this->store->remove('gone.txt');
        $this->expectException(NotFound::class);
        $this->store->get('gone.txt');
    }

    public function testGetMissingThrowsNotFound()
    {
        $this->expectException(NotFound::class);
        $this->store->get('missing.txt');
    }

    public function testGetMetaMissingThrowsNotFound()
    {
        $this->expectException(NotFound::class);
        $this->store->getMeta('missing.txt');
    }

    public function testRemoveMissingThrowsNotFound()
    {
        $this->expectException(NotFound::class);
        $this->store->remove('missing.txt');
    }

    public function testStreamWrapperOperations()
    {
        $this->useGCSForMedia($this->store);
        $path = 'media://dir/file.txt';

        $this->assertFalse(file_exists($path));
        $this->assertNotFalse(file_put_contents($path, 'streamed content'));
        $this->assertTrue(file_exists($path));
        $this->assertSame('streamed content', file_get_contents($path));
        $this->assertSame(strlen('streamed content'), filesize($path));
        $this->assertSame('streamed content', $this->store->get('dir/file.txt'));

        $this->assertTrue(unlink($path));
        $this->assertFalse(file_exists($path));
    }
}
