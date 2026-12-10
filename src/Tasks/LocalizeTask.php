<?php

namespace BenkIT\DeepLTranslation\Tasks;

use SilverStripe\Dev\BuildTask;
use SilverStripe\Core\ClassInfo;
use SilverStripe\ORM\DataObject;
use TractorCow\Fluent\Model\Locale;
use SilverStripe\PolyExecution\PolyOutput;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputOption;
use TractorCow\Fluent\Extension\FluentExtension;
use Symfony\Component\Console\Input\InputInterface;
use BenkIT\DeepLTranslation\Extensions\DeepLDataObjectExtension;

class LocalizeTask extends BuildTask
{
    protected static string $commandName = 'localize-objects';

    protected string $title = 'Localize Task';

    protected static string $description = 'Localize every single Fluent Object to a per parameter given locale and also translates it with DeepL, for both a confirmation flag is needed.';

    public function getOptions(): array
    {
        return [
            new InputOption('confirmLocalize', null, InputOption::VALUE_NONE, 'Actually copy objects to the target locale'),
            new InputOption('confirmTranslate', null, InputOption::VALUE_NONE, 'Actually translate objects with DeepL'),
        ];
    }

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        if (!class_exists(Locale::class)) {
            $output->writeln("The module 'tractorcow/silverstripe-fluent' is not installed.");

            return Command::FAILURE;
        }

        $confirmLocalize = (bool) $input->getOption('confirmLocalize');
        $confirmTranslate = (bool) $input->getOption('confirmTranslate');

        $locale_from = Locale::getDefault()->Locale;
        $locale_to = Locale::getCurrentLocale()->Locale;

        $output->writeln("Locale from is always default locale: $locale_from");
        $output->writeln("Target locale is the current Fluent locale: $locale_to");
        $output->writeln("To actually write/translate set 'confirmLocalize' or 'confirmTranslate'");

        $fluentExtensionOn = ClassInfo::classesWithExtension(FluentExtension::class, DataObject::class);
        if (!empty($fluentExtensionOn) && $confirmLocalize) {
            foreach ($fluentExtensionOn as $class) {
                $class::get()->each(function ($do) use ($locale_to, $output) {
                    if (!$do->existsInLocale($locale_to)) {
                        $do->copyToLocale($locale_to);
                        $output->writeln("$do->ClassName #$do->ID '$do->Title' copied to $locale_to");
                    }
                });
            }
        }

        $deeplExtensionOn = ClassInfo::classesWithExtension(DeepLDataObjectExtension::class, DataObject::class);
        if (!empty($deeplExtensionOn)) {
            if ($locale_from == $locale_to) {
                $output->writeln('To translate, locale_from needs to differ from locale_to');

                return Command::FAILURE;
            }
            foreach ($deeplExtensionOn as $class) {
                $class::get()->each(function ($do) use ($locale_from, $locale_to, $confirmTranslate, $output) {
                    if ($do->existsInLocale($locale_to)) {
                        if ($confirmTranslate) {
                            $do->deeplTranslateObject($locale_from, $locale_to);
                        }
                        $output->writeln("$do->ClassName #$do->ID '$do->Title' translated to $locale_to");
                    }
                });
            }
        }

        return Command::SUCCESS;
    }
}
