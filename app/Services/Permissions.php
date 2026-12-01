<?php

namespace App\Services;

/**
 * Single source of truth for permissions and the initial role matrix.
 * Permission names follow "{module}.{action}".
 */
class Permissions
{
    public const MODULES = [
        'pages' => ['view', 'create', 'update', 'delete', 'publish'],
        'menus' => ['view', 'update'],
        'media' => ['view', 'create', 'update', 'delete', 'view_private'],
        'programs' => ['view', 'create', 'update', 'delete', 'publish'],
        'events' => ['view', 'create', 'update', 'delete', 'publish'],
        'forms' => ['view', 'create', 'update', 'delete'],
        'registrations' => ['view', 'view_all', 'update', 'decide', 'export'],
        'beneficiaries' => ['view', 'update', 'export', 'erase'],
        'interests' => ['view', 'update', 'delete', 'export'],
        'posts' => ['view', 'create', 'update', 'delete', 'publish'],
        'documents' => ['view', 'create', 'update', 'delete', 'publish'],
        'messages' => ['view', 'update', 'delete'],
        'faqs' => ['view', 'create', 'update', 'delete'],
        'taxonomies' => ['view', 'create', 'update', 'delete'],
        'users' => ['view', 'create', 'update', 'delete'],
        'roles' => ['view', 'create', 'update', 'delete'],
        'settings' => ['view', 'update'],
        'reports' => ['view', 'export'],
        'audit' => ['view'],
        'system' => ['view'],
    ];

    public static function all(): array
    {
        $out = [];
        foreach (self::MODULES as $module => $actions) {
            foreach ($actions as $action) {
                $out[] = "$module.$action";
            }
        }

        return $out;
    }

    /** Initial roles. Super admin is handled by Gate::before (all permissions). */
    public static function roles(): array
    {
        $content = ['pages.view', 'pages.create', 'pages.update', 'menus.view', 'menus.update', 'media.view', 'media.create', 'media.update', 'posts.view', 'posts.create', 'posts.update', 'documents.view', 'documents.create', 'documents.update', 'faqs.view', 'faqs.create', 'faqs.update'];

        $manager = array_values(array_diff(self::all(), [
            'users.delete', 'roles.create', 'roles.update', 'roles.delete', 'system.view', 'beneficiaries.erase',
        ]));

        return [
            'manager' => $manager,
            'content_editor' => $content, // NOTE: no *.publish by default
            'programs_officer' => ['programs.view', 'programs.create', 'programs.update', 'events.view', 'events.create', 'events.update', 'forms.view', 'forms.create', 'forms.update', 'registrations.view', 'registrations.update', 'registrations.decide', 'beneficiaries.view', 'media.view', 'media.create', 'taxonomies.view', 'reports.view'],
            'registration_officer' => ['registrations.view', 'registrations.view_all', 'registrations.update', 'registrations.decide', 'beneficiaries.view', 'beneficiaries.update', 'programs.view', 'events.view', 'interests.view', 'interests.update', 'messages.view', 'messages.update'],
            'reports_viewer' => ['reports.view'],
        ];
    }
}
