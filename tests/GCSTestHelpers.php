<?php
namespace Stack\Tests;

use Stack\BlobStore\GoogleCloudStorage;
use Stack\MediaFilesystem\StreamWrapper;

/**
 * Helpers for tests running against a real Google Cloud Storage bucket.
 *
 * The tests need STACK_TEST_GCS_BUCKET and Application Default Credentials.
 * They are skipped when the bucket is not configured.
 */
trait GCSTestHelpers
{
    private $gcsPrefix = null;
    private $localStore = null;

    private function gcsBucket(): string
    {
        $bucket = getenv('STACK_TEST_GCS_BUCKET');
        if (empty($bucket)) {
            $this->markTestSkipped('STACK_TEST_GCS_BUCKET is not set');
        }
        return $bucket;
    }

    /*
     * Every test uses its own prefix, so that concurrent runs do not collide.
     */
    private function newGCSBlobStore(): GoogleCloudStorage
    {
        $run = getenv('GITHUB_RUN_ID') ?: 'local';
        $attempt = getenv('GITHUB_RUN_ATTEMPT') ?: '0';
        $this->gcsPrefix = sprintf(
            '/phpunit/%s-%s-php%s-%s',
            $run,
            $attempt,
            PHP_MAJOR_VERSION . PHP_MINOR_VERSION,
            bin2hex(random_bytes(6))
        );
        return new GoogleCloudStorage($this->gcsBucket(), $this->gcsPrefix);
    }

    /*
     * The stream wrapper resolves its blob store by protocol and is only
     * usable with the default `media` protocol. Swap the local blob store
     * registered by the mu-plugin for a GCS one.
     */
    private function useGCSForMedia(GoogleCloudStorage $store): void
    {
        $clients = new \ReflectionProperty(StreamWrapper::class, 'clients');
        $this->localStore = $clients->getValue()['media'];

        StreamWrapper::unregister('media');
        StreamWrapper::register($store, 'media');
    }

    private function restoreLocalMedia(): void
    {
        if (null === $this->localStore) {
            return;
        }
        StreamWrapper::unregister('media');
        StreamWrapper::register($this->localStore, 'media');
        $this->localStore = null;
    }

    private function removeGCSPrefix(): void
    {
        if (null === $this->gcsPrefix) {
            return;
        }
        $client = new \Google\Cloud\Storage\StorageClient();
        $bucket = $client->bucket($this->gcsBucket());
        foreach ($bucket->objects(['prefix' => ltrim($this->gcsPrefix, '/') . '/']) as $object) {
            $object->delete();
        }
        $this->gcsPrefix = null;
    }
}
