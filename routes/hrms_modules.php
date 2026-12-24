<?php

/*
| Onboarding, Performance reviews, Document & Asset, Compliance and Admin configuration modules.
| Loaded from RouteServiceProvider with the "web" middleware group.
| (Kept out of the XSS group so template/letter HTML is stored as written; output is escaped in views.)
*/

use App\Http\Controllers\Hrms\AdminConfigController as AC;
use App\Http\Controllers\Hrms\ComplianceController as CC;
use App\Http\Controllers\Hrms\DocumentAssetController as DC;
use App\Http\Controllers\Hrms\Form16Controller as F16;
use App\Http\Controllers\Hrms\OnboardingController as OC;
use App\Http\Controllers\Hrms\PerformanceReviewController as PC;
use Illuminate\Support\Facades\Route;

// Candidate pre-boarding portal (token secured, no login)
Route::get('onboarding-portal/{token}', [OC::class, 'portal'])->name('hrms.onboarding.portal');
Route::post('onboarding-portal/{token}/upload/{doc}', [OC::class, 'portalUpload'])->middleware('throttle:30,1')->name('hrms.onboarding.portal.upload');

Route::middleware('auth')->prefix('hr')->name('hrms.')->group(function () {

    // ---------- Onboarding ----------
    Route::prefix('onboarding')->group(function () {
        Route::get('offer-letters', [OC::class, 'offers'])->name('offers.index');
        Route::post('offer-letters', [OC::class, 'offerSave'])->name('offers.save');
        Route::get('offer-letters/{id}', [OC::class, 'offerShow'])->name('offers.show');
        Route::post('offer-letters/{id}/body', [OC::class, 'offerBody'])->name('offers.body');
        Route::get('offer-letters/{id}/pdf', [OC::class, 'offerPdf'])->name('offers.pdf');
        Route::post('offer-letters/{id}/status', [OC::class, 'offerStatus'])->name('offers.status');
        Route::post('offer-letters/{id}/delete', [OC::class, 'offerDelete'])->name('offers.delete');

        Route::get('/', [OC::class, 'index'])->name('onboarding.index');
        Route::post('/', [OC::class, 'store'])->name('onboarding.store');
        Route::get('{id}/view', [OC::class, 'show'])->name('onboarding.show');
        Route::post('{id}/update', [OC::class, 'update'])->name('onboarding.update');
        Route::post('{id}/delete', [OC::class, 'destroy'])->name('onboarding.delete');
        Route::post('{id}/item', [OC::class, 'addItem'])->name('onboarding.item');
        Route::post('task/{task}/toggle', [OC::class, 'toggleTask'])->name('onboarding.task.toggle');
        Route::post('task/{task}/delete', [OC::class, 'deleteTask'])->name('onboarding.task.delete');
        Route::post('document/{doc}/upload', [OC::class, 'uploadDocument'])->name('onboarding.doc.upload');
        Route::post('document/{doc}/verify', [OC::class, 'verifyDocument'])->name('onboarding.doc.verify');
        Route::get('document/{doc}/download', [OC::class, 'downloadDocument'])->name('onboarding.doc.download');
        Route::post('document/{doc}/delete', [OC::class, 'deleteDocument'])->name('onboarding.doc.delete');

        Route::get('checklist', [OC::class, 'checklist'])->name('checklist.index');
        Route::post('checklist', [OC::class, 'checklistSave'])->name('checklist.save');
        Route::post('checklist/{id}/delete', [OC::class, 'checklistDelete'])->name('checklist.delete');

        Route::get('probation', [OC::class, 'probations'])->name('probation.index');
        Route::post('probation', [OC::class, 'probationStore'])->name('probation.store');
        Route::post('probation/{id}/decide', [OC::class, 'probationDecide'])->name('probation.decide');
        Route::get('probation/{id}/letter', [OC::class, 'probationLetter'])->name('probation.letter');
        Route::post('probation/{id}/delete', [OC::class, 'probationDelete'])->name('probation.delete');

        Route::get('id-cards', [OC::class, 'idCards'])->name('idcards.index');
        Route::post('id-cards/print', [OC::class, 'idCardsPrint'])->name('idcards.print');
        Route::get('id-cards/{employee}', [OC::class, 'idCard'])->name('idcards.show');
    });
    Route::get('my/id-card', [OC::class, 'myIdCard'])->name('my.idcard');
    Route::get('my/offer-letters', [OC::class, 'myOffers'])->name('my.offers');
    Route::get('my/offer-letters/{id}/pdf', [OC::class, 'myOfferPdf'])->name('my.offers.pdf');
    Route::get('my/onboarding-documents', [OC::class, 'myOnboarding'])->name('my.onboarding');
    Route::post('my/onboarding-documents/add', [OC::class, 'myAddDocument'])->name('my.onboarding.add');
    Route::post('my/onboarding-documents/{doc}/upload', [OC::class, 'myUploadDocument'])->name('my.onboarding.upload');
    Route::get('my/onboarding-documents/{doc}/download', [OC::class, 'myDownloadDocument'])->name('my.onboarding.download');
    Route::get('my/probation', [OC::class, 'myProbation'])->name('my.probation');
    Route::get('my/probation/{id}/letter', [OC::class, 'myProbationLetter'])->name('my.probation.letter');
    Route::get('my/increments', [PC::class, 'myIncrements'])->name('my.increments');

    // ---------- Form 16 / 12BA ----------
    Route::get('form16', [F16::class, 'index'])->name('form16.index');
    Route::get('form16/{form}/{employee}', [F16::class, 'download'])->name('form16.download');
    Route::get('my/form16', [F16::class, 'mine'])->name('my.form16');

    // ---------- Performance ----------
    Route::prefix('performance')->name('performance.')->group(function () {
        Route::get('cycles', [PC::class, 'cycles'])->name('cycles');
        Route::post('cycles', [PC::class, 'cycleSave'])->name('cycle.save');
        Route::get('cycles/{id}', [PC::class, 'cycleShow'])->name('cycle');
        Route::post('cycles/{id}/delete', [PC::class, 'cycleDelete'])->name('cycle.delete');
        Route::post('cycles/{id}/participants', [PC::class, 'addParticipants'])->name('participants.add');
        Route::post('participants/{id}/update', [PC::class, 'updateParticipant'])->name('participant.update');
        Route::post('participants/{id}/remove', [PC::class, 'removeParticipant'])->name('participant.remove');
        Route::post('participants/{id}/finalize', [PC::class, 'hrFinalize'])->name('participant.finalize');
        Route::get('reviews/{id}', [PC::class, 'reviewShow'])->name('review.show');
        Route::get('dashboard', [PC::class, 'dashboard'])->name('dashboard');
        Route::get('increments', [PC::class, 'increments'])->name('increments');
        Route::post('increments', [PC::class, 'incrementStore'])->name('increment.store');
        Route::post('increments/{id}/decide', [PC::class, 'incrementDecide'])->name('increment.decide');
        Route::post('increments/{id}/delete', [PC::class, 'incrementDelete'])->name('increment.delete');

        Route::get('my-reviews', [PC::class, 'myReviews'])->name('my');
        Route::get('my-reviews/{id}', [PC::class, 'reviewForm'])->name('review.form');
        Route::post('my-reviews/{id}', [PC::class, 'reviewSubmit'])->name('review.submit');
    });

    // ---------- Document & Asset ----------
    Route::get('document-templates', [DC::class, 'templates'])->name('templates.index');
    Route::post('document-templates', [DC::class, 'templateSave'])->name('templates.save');
    Route::post('document-templates/{id}/delete', [DC::class, 'templateDelete'])->name('templates.delete');
    Route::post('document-templates/generate', [DC::class, 'templateGenerate'])->name('templates.generate');

    Route::get('asset-assignments', [DC::class, 'assets'])->name('asset_assignments.index');
    Route::post('asset-assignments', [DC::class, 'assetAssign'])->name('asset_assignments.assign');
    Route::post('asset-assignments/{id}/return', [DC::class, 'assetReturn'])->name('asset_assignments.return');
    Route::post('asset-assignments/{id}/delete', [DC::class, 'assetAssignmentDelete'])->name('asset_assignments.delete');

    Route::get('document-library', [DC::class, 'library'])->name('library.index');
    Route::post('document-library', [DC::class, 'libraryStore'])->name('library.store');
    Route::get('document-library/{id}', [DC::class, 'libraryShow'])->name('library.show');
    Route::post('document-library/{id}/update', [DC::class, 'libraryUpdate'])->name('library.update');
    Route::post('document-library/{id}/version', [DC::class, 'libraryNewVersion'])->name('library.version');
    Route::post('document-library/{id}/restore/{version}', [DC::class, 'libraryRestoreVersion'])->name('library.restore_version');
    Route::get('document-library/{id}/download/{version?}', [DC::class, 'libraryDownload'])->name('library.download');
    Route::post('document-library/{id}/delete', [DC::class, 'libraryDelete'])->name('library.delete');
    Route::post('document-library/{id}/undelete', [DC::class, 'libraryUndelete'])->name('library.undelete');

    Route::get('expiry-tracker', [DC::class, 'expiry'])->name('expiry.index');

    // ---------- Compliance ----------
    Route::get('compliance-calendar', [CC::class, 'index'])->name('compliance.index');
    Route::post('compliance-calendar', [CC::class, 'save'])->name('compliance.save');
    Route::post('compliance-calendar/{id}/complete', [CC::class, 'complete'])->name('compliance.complete');
    Route::post('compliance-calendar/{id}/delete', [CC::class, 'delete'])->name('compliance.delete');

    Route::get('policy-handbook', [CC::class, 'policies'])->name('policies.index');
    Route::post('policy-handbook/{policy}/upload', [CC::class, 'policyUpload'])->name('policies.upload');
    Route::get('policy-handbook/{policy}/acknowledgements', [CC::class, 'policyAcks'])->name('policies.acks');
    Route::get('policy-handbook/file/{file}', [CC::class, 'policyFile'])->name('policies.file');
    Route::get('my/policies', [CC::class, 'myPolicies'])->name('my.policies');
    Route::post('my/policies/{policy}/acknowledge', [CC::class, 'acknowledge'])->name('my.policies.ack');

    // ---------- Admin & configuration ----------
    Route::get('settings/masters', [AC::class, 'masters'])->name('masters.index');

    Route::get('settings/custom-fields', [AC::class, 'customFields'])->name('custom_fields.index');
    Route::post('settings/custom-fields', [AC::class, 'customFieldSave'])->name('custom_fields.save');
    Route::post('settings/custom-fields/{id}/delete', [AC::class, 'customFieldDelete'])->name('custom_fields.delete');
    Route::get('settings/employee-custom-fields', [AC::class, 'employeeFields'])->name('custom_fields.employee');
    Route::post('settings/employee-custom-fields/{employee}', [AC::class, 'employeeFieldsSave'])->name('custom_fields.employee.save');

    Route::get('settings/approval-workflows', [AC::class, 'workflows'])->name('workflows.index');
    Route::post('settings/approval-workflows', [AC::class, 'workflowSave'])->name('workflows.save');
    Route::post('settings/approval-workflows/{id}/delete', [AC::class, 'workflowDelete'])->name('workflows.delete');

    Route::get('settings/notification-templates', [AC::class, 'notificationTemplates'])->name('notification_templates.index');
    Route::post('settings/notification-templates', [AC::class, 'notificationTemplateSave'])->name('notification_templates.save');
    Route::post('settings/notification-templates/{id}/delete', [AC::class, 'notificationTemplateDelete'])->name('notification_templates.delete');

    Route::get('settings/subscriptions', [AC::class, 'subscriptions'])->name('subscriptions.index');
    Route::post('settings/subscriptions/plan', [AC::class, 'planSave'])->name('subscriptions.plan.save');
    Route::post('settings/subscriptions/plan/{id}/delete', [AC::class, 'planDelete'])->name('subscriptions.plan.delete');
    Route::post('settings/subscriptions/subscribe', [AC::class, 'subscribe'])->name('subscriptions.subscribe');
    Route::post('settings/subscriptions/customize', [AC::class, 'customizeCompanySubscription'])->name('subscriptions.customize');
    Route::get('settings/subscriptions/{id}/invoice', [AC::class, 'subscriptionInvoice'])->name('subscriptions.invoice');
    Route::get('settings/companies', [AC::class, 'companiesIndex'])->name('companies.index');
    Route::post('settings/companies', [AC::class, 'companyStore'])->name('companies.store');
    Route::get('settings/companies/{id}/stats', [AC::class, 'companyStats'])->name('companies.stats');

    Route::get('settings/api-integrations', [AC::class, 'api'])->name('api.index');
    Route::post('settings/api-integrations/token', [AC::class, 'tokenCreate'])->name('api.token.create');
    Route::post('settings/api-integrations/token/{id}/revoke', [AC::class, 'tokenRevoke'])->name('api.token.revoke');
    Route::post('settings/api-integrations/integration', [AC::class, 'integrationSave'])->name('api.integration.save');
    Route::post('settings/api-integrations/integration/{id}/test', [AC::class, 'integrationTest'])->name('api.integration.test');
    Route::post('settings/api-integrations/integration/{id}/delete', [AC::class, 'integrationDelete'])->name('api.integration.delete');
});
