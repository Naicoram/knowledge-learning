<?php

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * Common configuration of every back-office CRUD screen:
 * French date format, "detail" action and display of the audit columns
 * (created_at, updated_at, created_by, updated_by).
 *
 * @template TEntity of object
 *
 * @extends AbstractCrudController<TEntity>
 */
abstract class AbstractAuditedCrudController extends AbstractCrudController
{
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setDateTimeFormat('dd/MM/yyyy HH:mm')
            ->setDefaultSort(['id' => 'ASC'])
            ->setPaginatorPageSize(20);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    /**
     * Audit fields, shown on the detail page only (filled automatically, never editable).
     *
     * @return iterable<DateTimeField|TextField>
     */
    protected function auditFields(): iterable
    {
        yield DateTimeField::new('createdAt', 'Créé le')->onlyOnDetail();
        yield TextField::new('createdBy', 'Créé par')->onlyOnDetail();
        yield DateTimeField::new('updatedAt', 'Modifié le')->onlyOnDetail();
        yield TextField::new('updatedBy', 'Modifié par')->onlyOnDetail();
    }
}
