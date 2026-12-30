<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\SchemaEssentials\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\DataContainer;
use Contao\UserModel;
use Symfony\Contracts\Translation\TranslatorInterface;

#[AsCallback(table: 'tl_user', target: 'fields.schemaAuthorPage.save')]
class AuthorPageUniqueListener
{
    public function __construct(
        private readonly ContaoFramework $framework,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function __invoke(mixed $value, DataContainer $dc): mixed
    {
        $pageId = (int) $value;

        if ($pageId < 1) {
            return $value;
        }

        $owner = $this->framework->getAdapter(UserModel::class)->findOneBy(['tl_user.schemaAuthorPage=?', 'tl_user.id!=?'], [$pageId, (int) $dc->id]);

        if (null !== $owner) {
            throw new \RuntimeException($this->translator->trans('tl_user.schemaAuthorPageTaken', [(string) $owner->name], 'contao_tl_user'));
        }

        return $value;
    }
}
