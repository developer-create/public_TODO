<?php

namespace Modules\ManagementDiscussion\Http\Controllers;

use Illuminate\Http\Request;
use Modules\ManagementDiscussion\Utils\ManagementDashboardData;

class DashboardController extends BaseController
{
    public function index(Request $request)
    {
        $this->authorizeView();
        $data = ManagementDashboardData::build($this->businessId(), $request);

        return view('management_discussion::dashboard.index', compact('data'));
    }

    public function stats(Request $request)
    {
        $this->authorizeView();

        return response()->json(ManagementDashboardData::build($this->businessId(), $request));
    }
}
