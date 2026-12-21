<?php

namespace App\Controller\Admin;

use App\Entity\Certification;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;

/**
 * Back-office consultation of {@see Certification} records.
 * They are created by the learning process only (read-only here, deletion allowed).
 *
 * @extends AbstractAuditedCrudController<Certification>
 */
class CertificationCrudController extends AbstractAuditedCrudController
{
    public static function getEntityFqcn(): string
    {
        return Certification::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return parent::configureCrud($crud)
            ->setEntityLabelInSingular('Certification')
            ->setEntityLabelInPlural('Certifications');
    }

    public function configureActions(Actions $actions): Actions
    {
        return parent::configureActions($actions)->disable(Action::NEW, Action::EDIT);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->onlyOnIndex();
        yield AssociationField::new('user', 'Utilisateur');
        yield AssociationField::new('theme', 'Thème');
        yield DateTimeField::new('obtainedAt', 'Obtenue le');
        yield from $this->auditFields();
    }
}
