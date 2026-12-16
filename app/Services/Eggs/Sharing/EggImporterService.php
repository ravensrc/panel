<?php

namespace ravensrc\Services\Eggs\Sharing;

use Ramsey\Uuid\Uuid;
use ravensrc\Models\Egg;
use ravensrc\Models\Nest;
use Illuminate\Support\Arr;
use ravensrc\Models\EggVariable;
use Illuminate\Http\UploadedFile;
use Illuminate\Database\ConnectionInterface;
use ravensrc\Services\Eggs\EggParserService;

class EggImporterService
{
    public function __construct(protected ConnectionInterface $connection, protected EggParserService $parser)
    {
    }

    /**
     * Take an uploaded JSON file and parse it into a new egg.
     *
     * @throws \ravensrc\Exceptions\Service\InvalidFileUploadException|\Throwable
     */
    public function handle(UploadedFile $file, ?int $nest = null): Egg
    {
        $parsed = $this->parser->handle($file);

        $nest = $nest ? Nest::findOrFail($nest) : null;

        return $this->connection->transaction(function () use ($nest, $parsed) {
            $egg = (new Egg())->forceFill([
                'uuid' => Uuid::uuid4()->toString(),
                'nest_id' => $nest?->id,
                'author' => Arr::get($parsed, 'author'),
                'copy_script_from' => null,
            ]);

            $egg = $this->parser->fillFromParsed($egg, $parsed);
            $egg->save();

            foreach ($parsed['variables'] ?? [] as $variable) {
                EggVariable::query()->forceCreate(array_merge($variable, ['egg_id' => $egg->id]));
            }

            return $egg;
        });
    }
}
