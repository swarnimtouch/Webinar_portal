<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;

if (!function_exists('event_route')) {
    function event_route(string $name, array $parameters = []): string
    {
        $company = request()->route('company');
        $slug = request()->route('slug');
        $routeName = $name;
        $defaults = ['slug' => $slug];
        $currentRouteName = (string) request()->route()?->getName();

        if (str_starts_with($currentRouteName, 'event.live.')) {
            $routeName = 'event.live.' . $name;
        } elseif ($company) {
            $routeName = 'company.local.' . $name;
            $defaults['company'] = $company;
        }

        return route($routeName, array_merge($defaults, $parameters));
    }
}

if (!function_exists('pre')) {
    function pre($data = null, $exit = true): void
    {
        echo '<pre>';
        print_r($data);
        echo '</pre>';
        if ($exit)
            exit;
    }
}

if (!function_exists('print_query')) {
    function print_query($query): string
    {
        return vsprintf(
            str_replace('?', '%s', $query->toSql()),
            collect($query->getBindings())->map(fn($b) => is_numeric($b) ? $b : "'$b'")->toArray()
        );
    }
}

if (!function_exists('breadcrumb')) {
    function breadcrumb(array $aBreadcrumb = []): string
    {
        $aBreadcrumb = array_merge(['Home' => route('admin.dashboard')], $aBreadcrumb);

        if (empty($aBreadcrumb)) {
            return '';
        }

        $html = '';
        $i = 1;
        $total = count($aBreadcrumb);

        foreach ($aBreadcrumb as $key => $link) {
            $label = htmlspecialchars(ucfirst($key), ENT_QUOTES, 'UTF-8');
            $url = $link !== ''
                ? htmlspecialchars($link, ENT_QUOTES, 'UTF-8')
                : 'javascript:void(0)';

            $html .= '<li class="breadcrumb-item text-muted">';
            $html .= '<a href="' . $url . '" class="text-muted text-hover-primary">';
            $html .= $label;
            $html .= '</a>';
            $html .= '</li>';

            if ($total > $i) {
                $html .= '<li class="breadcrumb-item">';
                $html .= '<span class="bullet bg-gray-200 w-5px h-2px"></span>';
                $html .= '</li>';
            }

            $i++;
        }

        return $html;
    }
}

function getModules($user_type = 'admin'): array
{
    $currentRoute = Route::current();
    $module = [];
    if ($user_type == 'admin') {
        $module = [
            [
                'route' => route('admin.dashboard'),
                'name' => 'Dashboard',
                'icon' => 'bi bi-grid fs-3',
                'child' => [],
                'all_routes' => ['admin.dashboard']
            ],
            [
                'route' => route('admin.events'),
                'name' => 'Events',
                'icon' => 'bi bi-calendar-event',
                'child' => [],
                'all_routes' => ['admin.events', 'admin.events.add_edit_form']
            ],
            [
                'route' => route('admin.sub_admin'),
                'name' => 'Sub Admin',
                'icon' => 'bi bi-person-x-fill',
                'child' => [],
                'all_routes' => ['admin.sub_admin', 'admin.sub_admin.add_edit_form']
            ],
            [
                'route' => route('admin.user.index'),
                'name' => 'Users',
                'icon' => 'bi bi-people fs-3',
                'child' => [],
                'all_routes' => ['admin.user.index', 'admin.user.add_edit_form', 'admin.user.show']
            ],
            [
                'route' => route('admin.dynamic_fields'),
                'name' => 'Dynamic Fields',
                'icon' => 'bi bi-sliders',
                'child' => [],
                'all_routes' => ['admin.dynamic_fields', 'admin.dynamic_fields.save']
            ],
            [
                'route' => route('admin.user_attendance'),
                'name' => 'User Attendance',
                'icon' => 'bi-calendar-check',
                'child' => [],
                'all_routes' => ['admin.user_attendance']
            ],
            [
                'route' => route('admin.feedback.index'),
                'name' => 'Feedback',
                'icon' => 'bi-star',
                'child' => [],
                'all_routes' => ['admin.feedback.index']
            ],
            [
                'route' => route('admin.comments.index'),
                'name' => 'Comments',
                'icon' => 'bi-chat-left-text',
                'child' => [],
                'all_routes' => ['admin.comments.index']
            ],
            [
                'route' => route('admin.poll'),
                'name' => 'Polls',
                'icon' => 'bi-bar-chart',
                'child' => [],
                'all_routes' => ['admin.poll', 'admin.poll.add_edit_form']
            ],
            [
                'route' => route('admin.user_poll_result'),
                'name' => 'User Poll Answers',
                'icon' => 'bi-patch-question',
                'child' => [],
                'all_routes' => ['admin.user_poll_result']
            ],
            [
                'route' => route('admin.chat_log'),
                'name' => 'Chat Log',
                'icon' => 'bi-chat-dots',
                'child' => [],
                'all_routes' => ['admin.chat_log', 'admin.chat_log.show', 'admin.chat_log.send']
            ],
            [
                'route' => route('admin.certificate'),
                'name' => 'Certificate',
                'icon' => 'bi-award',
                'child' => [],
                'all_routes' => ['admin.certificate', 'admin.certificate.add_edit_form']
            ],
            [
                'route' => route('admin.certificate_log'),
                'name' => 'Certificate Log',
                'icon' => 'bi-journal-text',
                'child' => [],
                'all_routes' => ['admin.certificate_log']
            ],
            [
                'route' => '#',
                'name' => 'General Settings',
                'icon' => 'bi bi-gear',
                'child' => [
                    [
                        'route' => route('admin.settings'),
                        'name' => 'Site Settings',
                        'icon' => 'bi bi-sliders',
                        'all_routes' => ['admin.settings']
                    ],
                    [
                        'route' => route('admin.banners'),
                        'name' => 'Banners',
                        'icon' => 'bi bi-image',
                        'all_routes' => ['admin.banners', 'admin.banner.add_edit_form']
                    ],
                    [
                        'route' => route('admin.speakers'),
                        'name' => 'Speakers',
                        'icon' => 'bi bi-mic',
                        'all_routes' => ['admin.speakers', 'admin.speaker.add_edit_form']
                    ],
                    [
                        'route' => route('admin.brand'),
                        'name' => 'Brands',
                        'icon' => 'bi bi-tags',
                        'all_routes' => ['admin.brand', 'admin.brand.add_edit_form']
                    ],
                    [
                        'route' => route('admin.content'),
                        'name' => 'Content',
                        'icon' => 'bi bi-file-text',
                        'all_routes' => ['admin.content', 'admin.content.add_edit_form']
                    ],
                ],
                'all_routes' => [
                    'admin.settings', 'admin.banners', 'admin.banner.add_edit_form',
                    'admin.speakers', 'admin.speaker.add_edit_form',
                    'admin.brand', 'admin.brand.add_edit_form',
                    'admin.content', 'admin.content.add_edit_form'
                ]
            ],

        ];
    } else {
        $module = [
            [
                'route' => route('admin.dashboard'),
                'name' => 'Dashboard',
                'icon' => 'bi bi-grid fs-3',
                'child' => [],
                'all_routes' => ['admin.dashboard']
            ],
            [
                'route' => route('admin.user.index'),
                'name' => 'Users',
                'icon' => 'bi bi-people fs-3',
                'child' => [],
                'all_routes' => ['admin.user.index', 'admin.user.add_edit_form','admin.user.show']
            ],
            [
                'route' => route('admin.user_attendance'),
                'name' => 'User Attendance',
                'icon' => 'bi-calendar-check',
                'child' => [],
                'all_routes' => ['admin.user_attendance']
            ],
            [
                'route' => route('admin.feedback.index'),
                'name' => 'Feedback',
                'icon' => 'bi-star',
                'child' => [],
                'all_routes' => ['admin.feedback.index']
            ],
            [
                'route' => route('admin.comments.index'),
                'name' => 'Comments',
                'icon' => 'bi-chat-left-text',
                'child' => [],
                'all_routes' => ['admin.comments.index']
            ],
            [
                'route' => route('admin.user_poll_result'),
                'name' => 'User Poll Answers',
                'icon' => 'bi-patch-question',
                'child' => [],
                'all_routes' => ['admin.user_poll_result']
            ],
            [
                'route' => route('admin.chat_log'),
                'name' => 'Chat Log',
                'icon' => 'bi-chat-dots',
                'child' => [],
                'all_routes' => ['admin.chat_log', 'admin.chat_log.show', 'admin.chat_log.send']
            ],
            [
                'route' => route('admin.certificate_log'),
                'name' => 'Certificate Log',
                'icon' => 'bi-journal-text',
                'child' => [],
                'all_routes' => ['admin.certificate_log']
            ],
            [
                'route' => '#',
                'name' => 'General Settings',
                'icon' => 'bi bi-gear',
                'child' => [
                    [
                        'route' => route('admin.event_setting'),
                        'name' => 'Settings',
                        'icon' => 'bi bi-sliders',
                        'all_routes' => ['admin.event_setting']
                    ],
                    [
                        'route' => route('admin.banners'),
                        'name' => 'Banners',
                        'icon' => 'bi bi-image',
                        'all_routes' => ['admin.banners', 'admin.banner.add_edit_form']
                    ],
                    [
                        'route' => route('admin.speakers'),
                        'name' => 'Speakers',
                        'icon' => 'bi bi-mic',
                        'all_routes' => ['admin.speakers', 'admin.speaker.add_edit_form']
                    ],
                    [
                        'route' => route('admin.brand'),
                        'name' => 'Brands',
                        'icon' => 'bi bi-tags',
                        'all_routes' => ['admin.brand', 'admin.brand.add_edit_form']
                    ],
                    [
                        'route' => route('admin.content'),
                        'name' => 'Content',
                        'icon' => 'bi bi-file-text',
                        'all_routes' => ['admin.content', 'admin.content.add_edit_form']
                    ]
                ],
                'all_routes' => [
                    'admin.event_setting',
                    'admin.banners', 'admin.banner.add_edit_form',
                    'admin.speakers', 'admin.speaker.add_edit_form',
                    'admin.brand', 'admin.brand.add_edit_form',
                    'admin.content', 'admin.content.add_edit_form'
                ]
            ],

        ];
    }

    if ($user_type === 'sub_admin' && !auth('admin')->user()?->event?->allow_sub_admin_settings) {
        foreach ($module as &$item) {
            if (($item['name'] ?? null) !== 'General Settings') {
                continue;
            }

            $item['child'] = array_values(array_filter(
                $item['child'],
                fn (array $child) => !in_array('admin.event_setting', $child['all_routes'] ?? [], true)
            ));
            $item['all_routes'] = array_values(array_filter(
                $item['all_routes'],
                fn (string $route) => $route !== 'admin.event_setting'
            ));
        }
        unset($item);
    }

    if ($user_type === 'sub_admin') {
        $event = auth('admin')->user()?->event;
        $module = array_values(array_filter($module, function (array $item) use ($event) {
            if (($item['name'] ?? null) === 'Comments' && !$event?->enable_comments) return false;
            if (($item['name'] ?? null) === 'Chat Log' && !$event?->enable_live_chat) return false;
            if (($item['name'] ?? null) === 'Feedback' && !$event?->enable_feedback) return false;
            return true;
        }));
    }

    return $module;
}

/**
 * Server-side equivalent of the sub-admin menu.
 *
 * Menu visibility is only presentation; this list is also consumed by the
 * SubAdminMenuAccess middleware so a hidden module cannot be opened by URL.
 * Keep module route prefixes here when changing the sub-admin menu above.
 */
function sub_admin_can_access_route(?string $routeName): bool
{
    if (!$routeName || !str_starts_with($routeName, 'admin.')) {
        return false;
    }

    $routeName = substr($routeName, strlen('admin.'));

    $allowedRoutes = [
        'dashboard',
        'dashboard.location_report.export',
        'profile',
        'profile.update',
        'password',
        'password.update',
        'check-email-exists',
        'check-mobile-exists',
        'get-event-fields',
    ];

    $allowedPrefixes = [
        'user.',
        'users.',
        'event_setting',
        'user_attendance',
        'feedback.',
        'comments.',
        'user_poll_result',
        'chat_log',
        'certificate_log',
        'banners',
        'banner.',
        'speakers',
        'speaker.',
        'brand',
        'content',
    ];

    if (in_array($routeName, $allowedRoutes, true)) {
        return true;
    }

    foreach ($allowedPrefixes as $prefix) {
        if ($routeName === rtrim($prefix, '.') || str_starts_with($routeName, rtrim($prefix, '.') . '.')) {
            return true;
        }
    }

    return false;
}

function get_route($route)
{
    return $route;
}

function is_active_module(array $names, $nlevel = false): string
{
    $current = Route::currentRouteName();

    $isActive = in_array($current, $names);

    return $isActive
        ? ($nlevel ? "here show" : "active")
        : '';
}

function echo_extra_for_site_setting($extra = ""): string
{
    $string = "";
    $extra = json_decode($extra);
    if (!empty($extra) && (is_array($extra) || is_object($extra))) {
        foreach ($extra as $key => $item) {
            $string .= $key . '="' . $item . '" ';
        }
    }
    return $string;
}

function upload_file($file_name = "", $path = "")
{
    $file = "";
    $request = \request();
    if ($request->hasFile($file_name) && $path) {

        $file = $request->file($file_name)->store($path, 'local');
    } else {
        echo 'Provide Valid Const from web controller';
        die();
    }
    return $file;
}

function success_session($value = ""): void
{
    session()->flash('success', ucfirst($value));
}

function error_session($value = ""): void
{
    session()->flash('error', ucfirst($value));
}

function success_error_view_generator(): string
{
    $content = "";
    if (session()->has('error')) {
        $content = '<div class="alert alert-danger alert-dismissible d-flex flex-column flex-sm-row p-5 mb-10">
                    <span class="svg-icon svg-icon-2hx svg-icon-dark me-4 mb-5 mb-sm-0"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
															<path opacity="0.3" d="M20.5543 4.37824L12.1798 2.02473C12.0626 1.99176 11.9376 1.99176 11.8203 2.02473L3.44572 4.37824C3.18118 4.45258 3 4.6807 3 4.93945V13.569C3 14.6914 3.48509 15.8404 4.4417 16.984C5.17231 17.8575 6.18314 18.7345 7.446 19.5909C9.56752 21.0295 11.6566 21.912 11.7445 21.9488C11.8258 21.9829 11.9129 22 12.0001 22C12.0872 22 12.1744 21.983 12.2557 21.9488C12.3435 21.912 14.4326 21.0295 16.5541 19.5909C17.8169 18.7345 18.8277 17.8575 19.5584 16.984C20.515 15.8404 21 14.6914 21 13.569V4.93945C21 4.6807 20.8189 4.45258 20.5543 4.37824Z" fill="black"></path>
															<path d="M10.5606 11.3042L9.57283 10.3018C9.28174 10.0065 8.80522 10.0065 8.51412 10.3018C8.22897 10.5912 8.22897 11.0559 8.51412 11.3452L10.4182 13.2773C10.8099 13.6747 11.451 13.6747 11.8427 13.2773L15.4859 9.58051C15.771 9.29117 15.771 8.82648 15.4859 8.53714C15.1948 8.24176 14.7183 8.24176 14.4272 8.53714L11.7002 11.3042C11.3869 11.6221 10.874 11.6221 10.5606 11.3042Z" fill="black"></path>
														</svg></span>
                        <div class="d-flex flex-column text-light pe-0 pe-sm-10">
                            <h4 class="mb-1 text-dark">Error</h4>
                            <span class="text-dark">' . session('error') . '</span>
                            </div>
                            <button type="button" class="position-absolute position-sm-relative m-2 m-sm-0 top-0 end-0 btn btn-icon ms-sm-auto" data-bs-dismiss="alert">
                            <span class="svg-icon svg-icon-2x svg-icon-dark">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                                                                                    <rect opacity="0.5" x="6" y="17.3137" width="16" height="2" rx="1" transform="rotate(-45 6 17.3137)" fill="black"></rect>
                                                                                    <rect x="7.41422" y="6" width="16" height="2" rx="1" transform="rotate(45 7.41422 6)" fill="black"></rect>
                                                                                </svg>
                                                                                </span>
                        </button>
                    </div>';
    } elseif (session()->has('success')) {
        $content = '<div class="alert alert-success alert-dismissible d-flex flex-column flex-sm-row p-5 mb-10">
                    <span class="svg-icon svg-icon-2hx svg-icon-dark me-4 mb-5 mb-sm-0"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
															<path opacity="0.3" d="M20.5543 4.37824L12.1798 2.02473C12.0626 1.99176 11.9376 1.99176 11.8203 2.02473L3.44572 4.37824C3.18118 4.45258 3 4.6807 3 4.93945V13.569C3 14.6914 3.48509 15.8404 4.4417 16.984C5.17231 17.8575 6.18314 18.7345 7.446 19.5909C9.56752 21.0295 11.6566 21.912 11.7445 21.9488C11.8258 21.9829 11.9129 22 12.0001 22C12.0872 22 12.1744 21.983 12.2557 21.9488C12.3435 21.912 14.4326 21.0295 16.5541 19.5909C17.8169 18.7345 18.8277 17.8575 19.5584 16.984C20.515 15.8404 21 14.6914 21 13.569V4.93945C21 4.6807 20.8189 4.45258 20.5543 4.37824Z" fill="black"></path>
															<path d="M10.5606 11.3042L9.57283 10.3018C9.28174 10.0065 8.80522 10.0065 8.51412 10.3018C8.22897 10.5912 8.22897 11.0559 8.51412 11.3452L10.4182 13.2773C10.8099 13.6747 11.451 13.6747 11.8427 13.2773L15.4859 9.58051C15.771 9.29117 15.771 8.82648 15.4859 8.53714C15.1948 8.24176 14.7183 8.24176 14.4272 8.53714L11.7002 11.3042C11.3869 11.6221 10.874 11.6221 10.5606 11.3042Z" fill="black"></path>
														</svg></span>
                        <div class="d-flex flex-column text-light pe-0 pe-sm-10">
                            <h4 class="mb-1 text-dark">Success</h4>
                            <span class="text-dark">' . session('success') . '</span>
                            </div>
                            <button type="button" class="position-absolute position-sm-relative m-2 m-sm-0 top-0 end-0 btn btn-icon ms-sm-auto" data-bs-dismiss="alert">
                            <span class="svg-icon svg-icon-2x svg-icon-dark">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                                                                                    <rect opacity="0.5" x="6" y="17.3137" width="16" height="2" rx="1" transform="rotate(-45 6 17.3137)" fill="black"></rect>
                                                                                    <rect x="7.41422" y="6" width="16" height="2" rx="1" transform="rotate(45 7.41422 6)" fill="black"></rect>
                                                                                </svg>
                                                                                </span>
                        </button>
                    </div>';
    }
    return $content;
}

function get_error_html($error): string
{
    $content = "";
    if ($error->any() !== null && $error->any()) {
        foreach ($error->all() as $key => $value) {
            $content .= '<div class="alert alert-danger alert-dismissible mb-1" role="alert">';
            $content .= '<div class="alert-text">' . $value . '</div>';
            $content .= '<div class="alert-close"><i class="flaticon2-cross kt-icon-sm" data-dismiss="alert"></i></div>';
            $content .= '</div>';
        }
    }
    return $content;
}

if (!function_exists('un_link_file')) {
    function un_link_file($image_name = ""): true|Exception|string
    {
        $pass = true;
        if (!empty($image_name)) {
            try {
                $default_url = \Illuminate\Support\Facades\URL::to('/');
                $get_default_images = asset('public/assets/media/avatars/blank.png');
                $file_name = str_replace($default_url, '', $image_name);
                $default_image_list = is_array($get_default_images) ? str_replace($default_url, '', array_values($get_default_images)) : [];
                if (!in_array($file_name, $default_image_list)) {
                    Storage::delete($file_name);
                }
            } catch (Exception $exception) {
                $pass = $exception;
            }
        } else {
            $pass = 'Empty Field Name';
        }
        return $pass;
    }
}

if (!function_exists('pageTitle')) {
    function pageTitle()
    {
        $route = request()->route()?->getName();

        if (!$route) {
            return 'Dashboard';
        }

        $parts = explode('.', $route);

        $ignore = ['index', 'create', 'edit', 'store', 'update', 'destroy', 'show'];

        foreach ($parts as $part) {
            if (!in_array($part, $ignore)) {
                return ucfirst(str_replace('_', ' ', $part));
            }
        }

        return 'Dashboard';
    }
}

if (!function_exists('siteSetting')) {
    function siteSetting($key, $default = null)
    {
        return DB::table('general_settings')
            ->where('unique_name', $key)
            ->value('value') ?? $default;
    }
}


if (!function_exists('generate_slug')) {

    function generate_slug($name, $table = 'events', $ignoreId = null)
    {
        $slug = Str::slug($name);
        $originalSlug = $slug;
        $count = 1;
        while (true) {
            $query = DB::table($table)->where('slug', $slug);

            if ($ignoreId) {
                $query->where('id', '!=', $ignoreId);
            }

            if (!$query->exists()) {
                break;
            }
            $slug = $originalSlug . '-' . $count;
            $count++;
        }
        return $slug;
    }
}

function get_dynamic_fields()
{
    return [
        [
            'index_no' => 1,
            'field_name' => 'first_name',
            'label' => 'First Name',
            'attribute_id' => 1,
            'input_value' => null,
            'type' => 'default',
        ],
        [
            'index_no' => 2,
            'field_name' => 'last_name',
            'label' => 'Last Name',
            'attribute_id' => 1,
            'input_value' => null,
            'type' => 'default',
        ],
        [
            'index_no' => 3,
            'field_name' => 'email',
            'label' => 'Email',
            'attribute_id' => 1,
            'input_value' => null,
            'type' => 'default',
            'login_with' => 1,
        ],
        [
            'index_no' => 4,
            'field_name' => 'mobile_number',
            'label' => 'Mobile Number',
            'attribute_id' => 1,
            'input_value' => null,
            'type' => 'default',
        ],
        [
            'index_no' => 5,
            'field_name' => 'country',
            'label' => 'Country',
            'attribute_id' => 3,
            'input_value' => json_encode([
                'source' => 'countries',
                'value' => 'id',
                'label' => 'name'
            ]),
            'type' => 'default',
        ],
        [
            'index_no' => 6,
            'field_name' => 'state',
            'label' => 'State',
            'attribute_id' => 3,
            'input_value' => json_encode([
                'source' => 'states',
                'value' => 'id',
                'label' => 'name',
                'depends_on' => 'country'
            ]),
            'type' => 'default',
        ],
        [
            'index_no' => 7,
            'field_name' => 'city',
            'label' => 'City',
            'attribute_id' => 3,
            'input_value' => json_encode([
                'source' => 'cities',
                'value' => 'id',
                'label' => 'name',
                'depends_on' => 'state'
            ]),
            'type' => 'default',
        ],
        [
            'index_no' => 8,
            'field_name' => 'password',
            'label' => 'Password',
            'attribute_id' => 7,
            'input_value' => null,
            'type' => 'password',
        ],
    ];
}
