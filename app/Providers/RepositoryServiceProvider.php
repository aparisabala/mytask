<?php

namespace App\Providers;

use App\Repositories\BaseRepository;
use App\Repositories\IBaseRepository;
use Illuminate\Support\ServiceProvider;
//vpx_imports
use App\Repositories\Site\Goals\Job\Form\Store\IJobApplicationJobStoreRepository;
use App\Repositories\Site\Goals\Job\Form\Store\JobApplicationJobStoreRepository;
use App\Repositories\Site\Goals\LangTask\Form\Store\ILangTaskLangTaskStoreRepository;
use App\Repositories\Site\Goals\LangTask\Form\Store\LangTaskLangTaskStoreRepository;
use App\Repositories\Site\Goals\Stage\Form\Store\ILangStageStageStoreRepository;
use App\Repositories\Site\Goals\Stage\Form\Store\LangStageStageStoreRepository;
use App\Repositories\Site\Goals\Language\Form\Store\ILanguageLanguageStoreRepository;
use App\Repositories\Site\Goals\Language\Form\Store\LanguageLanguageStoreRepository;
use App\Repositories\Site\Goals\Study\Form\Store\IStudyLogStudyStoreRepository;
use App\Repositories\Site\Goals\Study\Form\Store\StudyLogStudyStoreRepository;
use App\Repositories\Site\Debts\Simulator\Form\Update\ISettingSimulatorUpdateRepository;
use App\Repositories\Site\Debts\Simulator\Form\Update\SettingSimulatorUpdateRepository;
use App\Repositories\Site\Debts\Lent\Form\Store\ILendingLentStoreRepository;
use App\Repositories\Site\Debts\Lent\Form\Store\LendingLentStoreRepository;
use App\Repositories\Site\Debts\Record\Form\Store\ILoanMoveRecordStoreRepository;
use App\Repositories\Site\Debts\Record\Form\Store\LoanMoveRecordStoreRepository;
use App\Repositories\Site\Debts\Loan\Form\Store\ILoanLoanStoreRepository;
use App\Repositories\Site\Debts\Loan\Form\Store\LoanLoanStoreRepository;
use App\Repositories\Site\Money\Payment\Form\Store\IPaymentPaymentStoreRepository;
use App\Repositories\Site\Money\Payment\Form\Store\PaymentPaymentStoreRepository;
use App\Repositories\Site\Money\Transfer\Form\Store\ITransferTransferStoreRepository;
use App\Repositories\Site\Money\Transfer\Form\Store\TransferTransferStoreRepository;
use App\Repositories\Site\Money\Account\Form\Store\IAccountAccountStoreRepository;
use App\Repositories\Site\Money\Account\Form\Store\AccountAccountStoreRepository;
use App\Repositories\Site\Money\Income\Form\Store\IIncomePlanIncomeStoreRepository;
use App\Repositories\Site\Money\Income\Form\Store\IncomePlanIncomeStoreRepository;
use App\Repositories\Site\Money\Entry\Form\Store\IEntryEntryStoreRepository;
use App\Repositories\Site\Money\Entry\Form\Store\EntryEntryStoreRepository;
use App\Repositories\Site\Plan\Review\Form\Update\IReviewReviewUpdateRepository;
use App\Repositories\Site\Plan\Review\Form\Update\ReviewReviewUpdateRepository;
use App\Repositories\Site\Plan\Task\Form\Store\ITaskTaskStoreRepository;
use App\Repositories\Site\Plan\Task\Form\Store\TaskTaskStoreRepository;
use App\Repositories\Site\Home\Setup\Form\Update\ISettingSetupUpdateRepository;
use App\Repositories\Site\Home\Setup\Form\Update\SettingSetupUpdateRepository;
use App\Repositories\Site\Settings\Data\Form\Update\ITaskDataUpdateRepository;
use App\Repositories\Site\Settings\Data\Form\Update\TaskDataUpdateRepository;
use App\Repositories\Site\Settings\Category\Form\Store\ISettingCategoryStoreRepository;
use App\Repositories\Site\Settings\Category\Form\Store\SettingCategoryStoreRepository;
use App\Repositories\Site\Settings\Password\Form\Update\IUserPasswordUpdateRepository;
use App\Repositories\Site\Settings\Password\Form\Update\UserPasswordUpdateRepository;
use App\Repositories\Site\Settings\Email\Form\Update\ISettingEmailUpdateRepository;
use App\Repositories\Site\Settings\Email\Form\Update\SettingEmailUpdateRepository;
use App\Repositories\Site\Settings\Plan\Form\Update\ISettingPlanUpdateRepository;
use App\Repositories\Site\Settings\Plan\Form\Update\SettingPlanUpdateRepository;
use App\Repositories\Admin\Hrm\User\Policy\IAdminUserPolicyRepository;
use App\Repositories\Admin\Hrm\User\Policy\AdminUserPolicyRepository;
use App\Repositories\Admin\Hrm\User\UserRole\Crud\IAdminUserRoleCrudRepository;
use App\Repositories\Admin\Hrm\User\UserRole\Crud\AdminUserRoleCrudRepository;
use App\Repositories\Admin\Hrm\User\Crud\IAdminUserCrudRepository;
use App\Repositories\Admin\Hrm\User\Crud\AdminUserCrudRepository;
class RepositoryServiceProvider extends ServiceProvider
{
        /**
         * Register any application services.
         */
        public function register(): void
        {
            $this->app->bind(abstract: IBaseRepository::class, concrete: BaseRepository::class);
            //vpx_attach
            $this->app->bind(abstract: IJobApplicationJobStoreRepository::class, concrete: JobApplicationJobStoreRepository::class);
            $this->app->bind(abstract: ILangTaskLangTaskStoreRepository::class, concrete: LangTaskLangTaskStoreRepository::class);
            $this->app->bind(abstract: ILangStageStageStoreRepository::class, concrete: LangStageStageStoreRepository::class);
            $this->app->bind(abstract: ILanguageLanguageStoreRepository::class, concrete: LanguageLanguageStoreRepository::class);
            $this->app->bind(abstract: IStudyLogStudyStoreRepository::class, concrete: StudyLogStudyStoreRepository::class);
            $this->app->bind(abstract: ISettingSimulatorUpdateRepository::class, concrete: SettingSimulatorUpdateRepository::class);
            $this->app->bind(abstract: ILendingLentStoreRepository::class, concrete: LendingLentStoreRepository::class);
            $this->app->bind(abstract: ILoanMoveRecordStoreRepository::class, concrete: LoanMoveRecordStoreRepository::class);
            $this->app->bind(abstract: ILoanLoanStoreRepository::class, concrete: LoanLoanStoreRepository::class);
            $this->app->bind(abstract: IPaymentPaymentStoreRepository::class, concrete: PaymentPaymentStoreRepository::class);
            $this->app->bind(abstract: ITransferTransferStoreRepository::class, concrete: TransferTransferStoreRepository::class);
            $this->app->bind(abstract: IAccountAccountStoreRepository::class, concrete: AccountAccountStoreRepository::class);
            $this->app->bind(abstract: IIncomePlanIncomeStoreRepository::class, concrete: IncomePlanIncomeStoreRepository::class);
            $this->app->bind(abstract: IEntryEntryStoreRepository::class, concrete: EntryEntryStoreRepository::class);
            $this->app->bind(abstract: IReviewReviewUpdateRepository::class, concrete: ReviewReviewUpdateRepository::class);
            $this->app->bind(abstract: ITaskTaskStoreRepository::class, concrete: TaskTaskStoreRepository::class);
            $this->app->bind(abstract: ISettingSetupUpdateRepository::class, concrete: SettingSetupUpdateRepository::class);
            $this->app->bind(abstract: ITaskDataUpdateRepository::class, concrete: TaskDataUpdateRepository::class);
            $this->app->bind(abstract: ISettingCategoryStoreRepository::class, concrete: SettingCategoryStoreRepository::class);
            $this->app->bind(abstract: IUserPasswordUpdateRepository::class, concrete: UserPasswordUpdateRepository::class);
            $this->app->bind(abstract: ISettingEmailUpdateRepository::class, concrete: SettingEmailUpdateRepository::class);
            $this->app->bind(abstract: ISettingPlanUpdateRepository::class, concrete: SettingPlanUpdateRepository::class);
            $this->app->bind(\App\Repositories\Api\V1\Admin\Dashboard\IAdminUserDashboardRepository::class, \App\Repositories\Api\V1\Admin\Dashboard\AdminUserDashboardRepository::class);
            $this->app->bind(\App\Repositories\Api\V1\Admin\Setup\IAdminUserSetupRepository::class, \App\Repositories\Api\V1\Admin\Setup\AdminUserSetupRepository::class);
            $this->app->bind(\App\Repositories\Api\V1\Admin\Setup\IAdminUserProfileUpdateRepository::class, \App\Repositories\Api\V1\Admin\Setup\AdminUserProfileUpdateRepository::class);
            $this->app->bind(\App\Repositories\Api\V1\Admin\Reset\IAdminUserResetRepository::class, \App\Repositories\Api\V1\Admin\Reset\AdminUserResetRepository::class);
            $this->app->bind(\App\Repositories\Admin\Hrm\User\Policy\Modal\UpdatePolicyItem\IUpdatePolicyItemRepository::class, \App\Repositories\Admin\Hrm\User\Policy\Modal\UpdatePolicyItem\UpdatePolicyItemRepository::class);
            $this->app->bind(\App\Repositories\Api\V1\Admin\Auth\IAdminApiAuthRepository::class, \App\Repositories\Api\V1\Admin\Auth\AdminApiAuthRepository::class);
            $this->app->bind(abstract: IAdminUserPolicyRepository::class, concrete: AdminUserPolicyRepository::class);
            $this->app->bind(abstract: IAdminUserRoleCrudRepository::class, concrete: AdminUserRoleCrudRepository::class);
            $this->app->bind(abstract: IAdminUserCrudRepository::class, concrete: AdminUserCrudRepository::class);
        }
}
