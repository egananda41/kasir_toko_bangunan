<?php

namespace App\Controllers;

use App\Services\ShiftService;

class ShiftController extends BaseController
{
    public function index()
    {
        $db      = db_connect();
        $userId  = (int) session()->get('user_id');
        $service = new ShiftService();
        $active  = $service->getActiveShift($userId);

        $activeSummary = $active ? $service->computeShiftSummary((int) $active['id']) : null;

        $builder = $db->table('cashier_shifts cs')
            ->select('cs.*, u.full_name AS cashier_name')
            ->join('users u', 'u.id = cs.user_id');

        if (!has_role(['pemilik', 'admin'])) {
            $builder->where('cs.user_id', $userId);
        }

        $shifts = $builder->orderBy('cs.opened_at', 'DESC')->limit(30)->get()->getResultArray();

        return view('pos/shifts', [
            'title'         => 'Shift Kasir',
            'activeShift'   => $active,
            'activeSummary' => $activeSummary,
            'shifts'        => $shifts,
        ]);
    }

    public function open()
    {
        try {
            $service = new ShiftService();
            $service->openShift(
                (int) session()->get('user_id'),
                (float) $this->request->getPost('opening_cash'),
                $this->request->getPost('notes')
            );
            $redirect = $this->request->getPost('redirect_to') ?: '/pos';
            return redirect()->to($redirect)->with('success', 'Shift kasir berhasil dibuka.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function close(int $id)
    {
        try {
            $service = new ShiftService();
            $service->closeShift(
                $id,
                (int) session()->get('user_id'),
                (float) $this->request->getPost('actual_cash'),
                $this->request->getPost('notes')
            );
            return redirect()->to('/kasir/shift')->with('success', 'Shift kasir berhasil ditutup.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
