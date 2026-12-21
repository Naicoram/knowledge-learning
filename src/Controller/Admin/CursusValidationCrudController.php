<?php

namespace App\Controller\Admin;

use App\Entity\CursusValidation;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;

/**
 * Back-office consultation of {@see CursusValidation} records.
 * They are created by the learning process only (read-only here, deletion allowed).
 *
 * @extends AbstractAuditedCrudController<CursusValidation>
 */
class CursusValidationCrudController extends AbstractAuditedCrudController
{
    public static function getEntityFqcn(): string
    {
        return CursusValidation::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return parent::configureCrud($crud)
            ->setEntityLabelInSingular('Cursus validé')
            ->setEntityLabelInPlural('Cursus validés');
    }

    public function configureActions(Actions $actions): Actions
    {
        return parent::configureActions($actions)->disable(Action::NEW, Action::EDIT);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->onlyOnIndex();
        yield AssociationField::new('user', 'Utilisateur');
        yield AssociationField::new('cursus', 'Cursus');
        yield DateTimeField::new('validatedAt', 'Validé le');
        yield from $this->auditFields();
    }
}
