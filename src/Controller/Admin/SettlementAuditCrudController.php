<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\SettlementAudit;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\DateTimeFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;

class SettlementAuditCrudController extends AbstractLifecycleStageCrudController
{
    public static function getEntityFqcn(): string
    {
        return SettlementAudit::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return parent::configureCrud($crud)
            ->setEntityLabelInSingular('结算审计流程')
            ->setEntityLabelInPlural('结算审计流程管理')
            ->setPageTitle(Crud::PAGE_INDEX, '结算审计流程列表')
            ->setPageTitle(Crud::PAGE_NEW, '新建结算审计流程')
            ->setPageTitle(Crud::PAGE_EDIT, '编辑结算审计流程')
            ->setPageTitle(Crud::PAGE_DETAIL, '结算审计流程详情')
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setPaginatorPageSize(20);
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('project', '所属项目')
            ->setRequired(true)
            ->autocomplete()
            ->setColumns(12);

        yield DateField::new('auditDate', '审计日期')
            ->setRequired(false)
            ->setColumns(6)
            ->setHelp('项目结算审计完成的日期');

        yield TextField::new('auditUnit', '审计机构')
            ->setRequired(false)
            ->setColumns(6)
            ->setHelp('承担结算审计的部门或第三方审计机构名称');

        foreach ($this->configureFilesFields('结算审计相关的文件：结算送审资料、结算审计报告、定案表等') as $field) {
            yield $field;
        }

        yield CollectionField::new('images', '附件图片')
            ->onlyOnDetail()
            ->setHelp('结算审计相关的图片资料');

        yield TextareaField::new('auditConclusionDetails', '审计结论')
            ->setRequired(false)
            ->setColumns(12)
            ->hideOnIndex()
            ->setHelp('结算审计的总体结论与审定造价说明');

        yield TextareaField::new('auditAdjustmentDetails', '审增审减明细')
            ->setRequired(false)
            ->setColumns(12)
            ->hideOnIndex()
            ->setHelp('送审金额、审定金额及核增核减原因明细');

        yield TextareaField::new('auditFindingsDetails', '审计发现问题')
            ->setRequired(false)
            ->setColumns(12)
            ->hideOnIndex()
            ->setHelp('审计过程中发现的合规性、工程量或计价问题');

        yield TextareaField::new('rectificationDetails', '审计整改情况')
            ->setRequired(false)
            ->setColumns(12)
            ->hideOnIndex()
            ->setHelp('针对审计意见的整改落实与回复情况');

        yield DateTimeField::new('createdAt', '创建时间')
            ->hideOnForm()
            ->setColumns(6);

        yield DateTimeField::new('updatedAt', '更新时间')
            ->hideOnForm()
            ->hideOnIndex()
            ->setColumns(6);
    }

    public function configureActions(Actions $actions): Actions
    {
        $reviewAction = Action::new('review', '审核')
            ->linkToCrudAction('reviewStage')
            ->setCssClass('btn btn-primary')
            ->renderAsButton();

        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_DETAIL, $reviewAction)
            ->setPermission(Action::DELETE, 'ROLE_ADMIN');
    }

    #[AdminRoute(path: '/{entityId}/review-stage', name: 'review_stage')]
    public function reviewStage(AdminContext $context): Response
    {
        $entity = $context->getEntity()->getInstance();

        $this->addFlash('info', '审核功能开发中');

        $adminUrlGenerator = $this->container->get(AdminUrlGenerator::class);
        $url = $adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::DETAIL)
            ->setEntityId($entity->getId())
            ->generateUrl();

        return $this->redirect($url);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(EntityFilter::new('project', '项目'))
            ->add(DateTimeFilter::new('auditDate', '审计日期'))
            ->add(DateTimeFilter::new('createdAt', '创建时间'));
    }
}
