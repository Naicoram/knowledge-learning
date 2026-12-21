<?php

namespace App\Controller\Admin;

use App\Entity\Lesson;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;

/**
 * Back-office management of the lessons.
 *
 * @extends AbstractAuditedCrudController<Lesson>
 */
class LessonCrudController extends AbstractAuditedCrudController
{
    public static function getEntityFqcn(): string
    {
        return Lesson::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return parent::configureCrud($crud)
            ->setEntityLabelInSingular('Leçon')
            ->setEntityLabelInPlural('Leçons');
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->onlyOnIndex();
        yield TextField::new('title', 'Titre');
        yield AssociationField::new('cursus', 'Cursus');
        yield IntegerField::new('position', 'Ordre');
        yield MoneyField::new('price', 'Prix')->setCurrency('EUR')->setStoredAsCents(true);
        yield UrlField::new('videoUrl', 'URL de la vidéo')->hideOnIndex();
        yield TextareaField::new('content', 'Contenu de la fiche')->hideOnIndex();
        yield from $this->auditFields();
    }
}
