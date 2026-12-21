<?php

namespace App\Controller\Admin;

use App\Entity\LessonValidation;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;

/**
 * Back-office consultation of {@see LessonValidation} records.
 * They are created by the learning process only (read-only here, deletion allowed).
 *
 * @extends AbstractAuditedCrudController<LessonValidation>
 */
class LessonValidationCrudController extends AbstractAuditedCrudController
{
    public static function getEntityFqcn(): string
    {
        return LessonValidation::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return parent::configureCrud($crud)
            ->setEntityLabelInSingular('Leçon validée')
            ->setEntityLabelInPlural('Leçons validées');
    }

    public function configureActions(Actions $actions): Actions
    {
        return parent::configureActions($actions)->disable(Action::NEW, Action::EDIT);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->onlyOnIndex();
        yield AssociationField::new('user', 'Utilisateur');
        yield AssociationField::new('lesson', 'Leçon');
        yield DateTimeField::new('validatedAt', 'Validée le');
        yield from $this->auditFields();
    }
}
