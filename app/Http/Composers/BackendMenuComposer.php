<?php

namespace App\Http\Composers;

use App\Enums\Status;
use App\Models\Language;
use App\Models\BackendMenu;
use Illuminate\Support\Facades\Request;

class BackendMenuComposer
{
    static $blockNodes = [];

    static function backendMenu1()
    {
        $user = auth()->user();
        $category = strtolower($user->business_category);

        $backendMenus = BackendMenu::where('status', 1);

        if ($category == 'food') {
            $backendMenus = $backendMenus->whereNotIn('name', [
                'manage_pharmacy',
                'manage_grocery',
                'manage_florist'
            ]);
        }

        if ($category == 'pharmacy') {
            $backendMenus = $backendMenus->whereIn('name', [
                'vendor_dashboard',
                'manage_pharmacy',
                'manage_products'
            ]);
        }

        if ($category == 'grocery') {
            $backendMenus = $backendMenus->whereIn('name', [
                'vendor_dashboard',
                'manage_grocery',
                'manage_products'
            ]);
        }

        if ($category == 'florist') {
            $backendMenus = $backendMenus->whereIn('name', [
                'vendor_dashboard',
                'manage_florist',
                'manage_products'
            ]);
        }

        $backendMenus = $backendMenus->orderBy('priority', 'ASC')
                                    ->get()
                                    ->toArray();

        $nodes = static::menuTree($backendMenus, static::$blockNodes);

        return $nodes;
    }
    static function backendMenu()
    {
        $user = auth()->user();
        $roleId = $user->myrole ?? 0;

       
        $usercategory=auth()->user()->business_category;
        if($usercategory=='Pharmacy')
        {
            $userMenu=['vendor_dashboard','manage_pharmacy','manage_products','vendor_orders'];
        }
        if($usercategory=='Grocery')
        {
            $userMenu=['vendor_dashboard','manage_grocery','manage_products','vendor_orders'];
        }
        if($usercategory=='Florist')
        {
            $userMenu=['vendor_dashboard','manage_florist','manage_products','vendor_orders'];
        }
        $backendMenus = BackendMenu::where(['status' => 1]);
        if((auth()->user()->business_category=='Pharmacy') || (auth()->user()->business_category=='Grocery') || (auth()->user()->business_category=='Florist'))
        {
            $backendMenus=$backendMenus->whereIn('name',$userMenu)->orderBy('priority','ASC');
        }else if(auth()->user()->business_category=='Food')
        {
            $userMenu=['manage_pharmacy','manage_grocery','manage_florist','vendor_dashboard','manage_products','vendor_orders'];
            $backendMenus=$backendMenus->whereNotIn('name',$userMenu);
        }else if($roleId == 4 | $roleId == 1){
            $userMenu=['vendor_orders'];
            $backendMenus=$backendMenus->whereNotIn('name',$userMenu);
        }
        $backendMenus=$backendMenus->get()->toArray();
        $myMenu = '';
        $nodes  = static::menuTree($backendMenus, static::$blockNodes);
        // dd($nodes,$backendMenus);
        return $nodes;
    }

    static function backendLanguage() 
    {
        return Language::where('status', Status::ACTIVE)->get();
    }

    static function menuTree(array $nodes, array $blockNodes = null)
    {
        $tree = [];
        $businessCategory = strtolower(auth()->user()->business_category);
        foreach ($nodes as $id => $node) {
            if (isset($node['link']) && !isset($blockNodes[$node['link']])) {

                if (in_array($node['link'], $blockNodes)) {
                    continue;
                }
                
                /*
                |--------------------------------------------------------------------------
                | Filter by business category
                |--------------------------------------------------------------------------
                */
                $menuName = strtolower($node['name']);
                
                // if (str_contains($menuName, 'grocery') && $businessCategory != 'grocery' || str_contains($menuName, 'pharmacy') && $businessCategory != 'pharmacy' || str_contains($menuName, 'florist') && $businessCategory != 'florist') {
                //     continue;
                // }
                
                
                if (($node['link'] != '#') && !blank(auth()->user()) && !auth()->user()->can($node['link'])) {
                    continue;
                }

                if ($node['parent_id'] == 0) {
                    $tree[$node['id']] = $node;
                } else {
                    if (!isset($tree[$node['parent_id']]['child'])) {
                        $tree[$node['parent_id']]['child'] = [];
                    }
                    $tree[$node['parent_id']]['child'][$node['id']] = $node;
                }
            }
        }
        
        return $tree;
    }

    static function classicFrontendMenu(array $nodes, string &$menu)
    {
        foreach ($nodes as $node) {
            if (isset($node['link'])) {

                $f              = 0;
                $dropdown       = 'nav-item dropdown ';
                $dropdownToggle = 'has-dropdown';
                $active         = '';

                if ($node['link'] == '#' && !isset($node['child'])) {
                    continue;
                }

                if (isset($node['child'])) {
                    $f          = 1;
                    $childArray = collect($node['child'])->pluck('link')->toArray();

                    $segmentLink = Request::segment(2);

                    if (in_array($segmentLink, $childArray)) {
                        $active = 'active';
                    }
                }

                if (Request::segment(2) == $node['link']) {
                    $active = 'active';
                }

                $icon = explode(",", $node['icon']);
                $iconList = 'fa-home';
                if (isset($icon[1])) {
                    $iconList = $icon[1];
                } else if (isset($icon[0])) {
                    $iconList = $icon[0];
                }

                $menu .= '<li class="' . ($f ? $dropdown : '') . $active . '">';
                $menu .= '<a class="nav-link ' . ($f ? $dropdownToggle : '') . '" href="' . url('admin/' . $node['link']) . '" >' .
                    '<i class="' . ($iconList) . '"></i> <span>' . (trans('menu.' . $node['name'])) . '</span></a>';

                if ($f) {
                    $menu .= '<ul class="dropdown-menu">';
                    static::classicFrontendMenu($node['child'], $menu);
                    $menu .= "</ul>";
                }
                $menu .= "</li>";
            }
        }
    }

    static function defaultFrontendMenu(array $nodes, string &$menu)
    {

        foreach ($nodes as $node) {
            if (isset($node['link'])) {

                $f              = 0;
                $dropdown       = 'nav-item dropdown ';
                $dropdownToggle = 'dropdown-toggle';
                $active         = '';

                if ($node['link'] == '#' && !isset($node['child'])) {
                    continue;
                }

                if (isset($node['child'])) {
                    $f          = 1;
                    $childArray = collect($node['child'])->pluck('link')->toArray();

                    $segmentLink = Request::segment(2);

                    if (in_array($segmentLink, $childArray)) {
                        $active = 'active';
                    }
                }

                if (Request::segment(2) == $node['link']) {
                    $active = 'active';
                }

                $icon = explode(",", $node['icon']);
                $iconList = 'fa-home';
                if (isset($icon[1])) {
                    $iconList = $icon[1];
                } else if (isset($icon[0])) {
                    $iconList = $icon[0];
                }

                $menu .= '<li class="' . ($f ? $dropdown : '') . $active . '">';
                $menu .= '<a class="nav-link ' . ($f ? $dropdownToggle : '') . '" href="' . url('admin/' . $node['link']) . '" ' . ($f ? 'data-bs-toggle="dropdown" data-bs-auto-close="false" role="button" aria-expanded="false"' : '') . ' >' .
                    '<span class="nav-link-icon d-md-none d-lg-inline-block">
                   <i class="' . ($iconList) . ' icon"></i></span> <span class="nav-link-title">' . (trans('menu.' . $node['name'])) . '</span></a>';

                if ($f) {
                    $menu .= '<ul class="dropdown-menu">';
                    static::defaultFrontendMenu($node['child'], $menu);
                    $menu .= "</ul>";
                }
                $menu .= "</li>";
            }
        }
    }
}
