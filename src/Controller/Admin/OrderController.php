<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Controller\Admin;

use Btw\Ecommerce\Repository\OrderRepository;
use Btw\Ecommerce\Repository\PaymentEventRepository;
use Btw\Ecommerce\Support\HttpException;
use Btw\Ecommerce\Support\Request;
use Btw\Ecommerce\Support\Response;
use Btw\Ecommerce\Support\Session;
use Btw\Ecommerce\Support\View;

final class OrderController
{
    /** Allowed status transitions for manual admin updates. */
    private const TRANSITIONS = [
        'pending' => ['cancelled'],
        'paid' => ['processing', 'cancelled'],
        'processing' => ['shipped', 'cancelled'],
        'shipped' => ['completed'],
        'completed' => [],
        'cancelled' => [],
        'failed' => [],
    ];

    private const STATUSES = [
        'pending' => 'Menunggu Pembayaran',
        'paid' => 'Dibayar',
        'processing' => 'Diproses',
        'shipped' => 'Dikirim',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'failed' => 'Gagal',
    ];

    public function __construct(
        private readonly OrderRepository $orders,
        private readonly PaymentEventRepository $events,
        private readonly View $view,
    ) {
    }

    public function index(Request $request): Response
    {
        $status = $request->queryText('status');
        if (!array_key_exists($status, self::STATUSES)) {
            $status = '';
        }
        $search = mb_substr($request->queryText('q'), 0, 80);
        $page = max(1, $request->queryInt('page', 1));
        $result = $this->orders->paginate($status !== '' ? $status : null, $search, $page, 15);

        return Response::html($this->view->render('admin/orders/index', [
            'title' => 'Pesanan',
            'result' => $result,
            'status' => $status,
            'search' => $search,
            'statuses' => self::STATUSES,
        ], 'layouts/admin'));
    }

    public function show(Request $request, string $id): Response
    {
        $order = $this->findOrFail($id);
        $events = [];
        if (is_string($order['invoice_number']) && $order['invoice_number'] !== '') {
            $events = $this->events->forInvoice($order['invoice_number']);
        }

        return Response::html($this->view->render('admin/orders/show', [
            'title' => 'Pesanan ' . $order['order_number'],
            'order' => $order,
            'items' => $this->orders->items((int) $order['id']),
            'statuses' => self::STATUSES,
            'nextStatuses' => self::TRANSITIONS[(string) $order['status']] ?? [],
            'events' => $events,
        ], 'layouts/admin'));
    }

    public function updateStatus(Request $request, string $id): Response
    {
        $order = $this->findOrFail($id);
        $target = $request->text('status');
        $allowed = self::TRANSITIONS[(string) $order['status']] ?? [];

        if (!in_array($target, $allowed, true)) {
            Session::flash('error', 'Perubahan status tidak diizinkan.');

            return Response::redirect('/admin/orders/' . (int) $order['id']);
        }

        $this->orders->updateStatus((int) $order['id'], $target);
        Session::flash('success', 'Status pesanan diperbarui menjadi "' . (self::STATUSES[$target] ?? $target) . '".');

        return Response::redirect('/admin/orders/' . (int) $order['id']);
    }

    /**
     * @return array<string, mixed>
     */
    private function findOrFail(string $id): array
    {
        $order = ctype_digit($id) ? $this->orders->findById((int) $id) : null;
        if ($order === null) {
            throw new HttpException(404, 'Pesanan tidak ditemukan.');
        }

        return $order;
    }
}
