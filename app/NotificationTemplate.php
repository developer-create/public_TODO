<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class NotificationTemplate extends Model
{
    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = ['id'];

    /**
     * Retrives notification template from database
     *
     * @param  int  $business_id
     * @param  string  $template_for
     * @return array $template
     */
    public static function getTemplate($business_id, $template_for)
    {
        $notif_template = NotificationTemplate::where('business_id', $business_id)
                                                        ->where('template_for', $template_for)
                                                        ->first();
        $default_template = collect(self::defaultNotificationTemplates($business_id))
            ->firstWhere('template_for', $template_for);
        $template = [
            'subject' => ! empty($notif_template->subject) ? $notif_template->subject : (($default_template['subject'] ?? '')),
            'sms_body' => ! empty($notif_template->sms_body) ? $notif_template->sms_body : (($default_template['sms_body'] ?? '')),
            'whatsapp_text' => ! empty($notif_template->whatsapp_text) ? $notif_template->whatsapp_text : '',
            'email_body' => ! empty($notif_template->email_body) ? $notif_template->email_body
                             : (($default_template['email_body'] ?? '')),
            'template_for' => $template_for,
            'cc' => ! empty($notif_template->cc) ? $notif_template->cc : '',
            'bcc' => ! empty($notif_template->bcc) ? $notif_template->bcc : '',
            'auto_send' => ! empty($notif_template->auto_send) ? 1 : 0,
            'auto_send_sms' => ! empty($notif_template->auto_send_sms) ? 1 : 0,
            'auto_send_wa_notif' => ! empty($notif_template->auto_send_wa_notif)
             ? 1 : 0,
        ];

        return $template;
    }

    public static function customerNotifications()
    {
        return [
            'new_sale' => [
                'name' => __('lang_v1.new_sale'),
                'extra_tags' => [
                    ['{business_name}', '{business_logo}'],
                    ['{invoice_number}', '{invoice_url}', '{total_amount}', '{paid_amount}', '{due_amount}', '{cumulative_due_amount}', '{due_date}'],
                    ['{location_name}', '{location_address}', '{location_email}', '{location_phone}', '{location_custom_field_1}', '{location_custom_field_2}', '{location_custom_field_3}', '{location_custom_field_4}'],
                    ['{contact_name}', '{contact_custom_field_1}', '{contact_custom_field_2}', '{contact_custom_field_3}', '{contact_custom_field_4}', '{contact_custom_field_5}', '{contact_custom_field_6}', '{contact_custom_field_7}', '{contact_custom_field_8}', '{contact_custom_field_9}', '{contact_custom_field_10}'],
                    ['{sell_custom_field_1}', '{sell_custom_field_2}', '{sell_custom_field_3}', '{sell_custom_field_4}'],
                    ['{shipping_custom_field_1}', '{shipping_custom_field_2}', '{shipping_custom_field_3}', '{shipping_custom_field_4}', '{shipping_custom_field_5}'],
                ],
            ],
            'payment_received' => [
                'name' => __('lang_v1.payment_received'),
                'extra_tags' => [
                    ['{business_name}', '{business_logo}'],
                    ['{invoice_number}', '{payment_ref_number}', '{received_amount}'],
                    ['{contact_name}', '{contact_custom_field_1}', '{contact_custom_field_2}', '{contact_custom_field_3}', '{contact_custom_field_4}', '{contact_custom_field_5}', '{contact_custom_field_6}', '{contact_custom_field_7}', '{contact_custom_field_8}', '{contact_custom_field_9}', '{contact_custom_field_10}'],
                ],
            ],
            'payment_reminder' => [
                'name' => __('lang_v1.payment_reminder'),
                'extra_tags' => [
                    ['{business_name}', '{business_logo}'],
                    ['{invoice_number}', '{due_amount}', '{cumulative_due_amount}', '{due_date}'],
                    ['{contact_name}', '{contact_custom_field_1}', '{contact_custom_field_2}', '{contact_custom_field_3}', '{contact_custom_field_4}', '{contact_custom_field_5}', '{contact_custom_field_6}', '{contact_custom_field_7}', '{contact_custom_field_8}', '{contact_custom_field_9}', '{contact_custom_field_10}'],

                ],
            ],
            'new_booking' => [
                'name' => __('lang_v1.new_booking'),
                'extra_tags' => self::bookingNotificationTags(),
            ],
            'new_quotation' => [
                'name' => __('lang_v1.new_quotation'),
                'extra_tags' => [
                    ['{business_name}', '{business_logo}'],
                    ['{invoice_number}', '{total_amount}', '{quote_url}'],
                    ['{location_name}', '{location_address}', '{location_email}', '{location_phone}', '{location_custom_field_1}', '{location_custom_field_2}', '{location_custom_field_3}', '{location_custom_field_4}'],
                    ['{contact_name}', '{contact_custom_field_1}', '{contact_custom_field_2}', '{contact_custom_field_3}', '{contact_custom_field_4}', '{contact_custom_field_5}', '{contact_custom_field_6}', '{contact_custom_field_7}', '{contact_custom_field_8}', '{contact_custom_field_9}', '{contact_custom_field_10}'],

                ],
            ],
        ];
    }

    public static function generalNotifications()
    {
        return [
            'send_ledger' => [
                'name' => __('lang_v1.send_ledger'),
                'extra_tags' => [
                    ['{business_name}', '{business_logo}'],
                    ['{balance_due}'],
                    ['{contact_name}', '{contact_custom_field_1}', '{contact_custom_field_2}', '{contact_custom_field_3}', '{contact_custom_field_4}', '{contact_custom_field_5}', '{contact_custom_field_6}', '{contact_custom_field_7}', '{contact_custom_field_8}', '{contact_custom_field_9}', '{contact_custom_field_10}'],
                ],
            ],
            'project_update' => [
                'name' => 'Project Update',
                'extra_tags' => [
                    ['{project_name}', '{event_type}', '{actor_name}', '{event_time}'],
                ],
            ],
            'task_update' => [
                'name' => 'Task Update',
                'extra_tags' => [
                    ['{project_name}', '{task_name}', '{event_type}', '{actor_name}', '{event_time}'],
                ],
            ],
            'ticket_update' => [
                'name' => 'Ticket Update',
                'extra_tags' => [
                    ['{project_name}', '{task_name}', '{ticket_title}', '{ticket_status}', '{event_type}', '{actor_name}', '{event_time}'],
                ],
            ],
            'comment_update' => [
                'name' => 'Comment Update',
                'extra_tags' => [
                    ['{project_name}', '{task_name}', '{comment_text}', '{actor_name}', '{event_time}'],
                ],
            ],
            'todo_assignment' => [
                'name' => 'ToDo Assignment',
                'extra_tags' => [
                    ['{task_id}', '{task_name}', '{assigned_by}', '{event_time}'],
                ],
            ],
            'leave_request' => [
                'name' => 'Leave Request',
                'extra_tags' => [
                    ['{employee_name}', '{ref_no}', '{start_date}', '{end_date}', '{status}', '{event_time}'],
                ],
            ],
        ];
    }

    public static function supplierNotifications()
    {
        return [
            'new_order' => [
                'name' => __('lang_v1.new_order'),
                'extra_tags' => [
                    ['{business_name}', '{business_logo}'],
                    ['{order_ref_number}', '{total_amount}', '{received_amount}', '{due_amount}'],
                    ['{location_name}', '{location_address}', '{location_email}', '{location_phone}', '{location_custom_field_1}', '{location_custom_field_2}', '{location_custom_field_3}', '{location_custom_field_4}'],
                    ['{purchase_custom_field_1}', '{purchase_custom_field_2}', '{purchase_custom_field_3}', '{purchase_custom_field_4}', '{contact_business_name}'],
                    ['{contact_name}', '{contact_custom_field_1}', '{contact_custom_field_2}', '{contact_custom_field_3}', '{contact_custom_field_4}', '{contact_custom_field_5}', '{contact_custom_field_6}', '{contact_custom_field_7}', '{contact_custom_field_8}', '{contact_custom_field_9}', '{contact_custom_field_10}'],
                    ['{shipping_custom_field_1}', '{shipping_custom_field_2}', '{shipping_custom_field_3}', '{shipping_custom_field_4}', '{shipping_custom_field_5}'],
                ],
            ],
            'payment_paid' => [
                'name' => __('lang_v1.payment_paid'),
                'extra_tags' => [
                    ['{business_name}', '{business_logo}'],
                    ['{order_ref_number}', '{payment_ref_number}', '{paid_amount}'],
                    ['{contact_name}', '{contact_business_name}', '{contact_custom_field_1}', '{contact_custom_field_2}', '{contact_custom_field_3}', '{contact_custom_field_4}', '{contact_custom_field_5}', '{contact_custom_field_6}', '{contact_custom_field_7}', '{contact_custom_field_8}', '{contact_custom_field_9}', '{contact_custom_field_10}'],
                ],
            ],
            'items_received' => [
                'name' => __('lang_v1.items_received'),
                'extra_tags' => [
                    ['{business_name}', '{business_logo}'],
                    ['{order_ref_number}'],
                    ['{contact_business_name}', '{contact_name}', '{contact_custom_field_1}', '{contact_custom_field_2}', '{contact_custom_field_3}', '{contact_custom_field_4}', '{contact_custom_field_5}', '{contact_custom_field_6}', '{contact_custom_field_7}', '{contact_custom_field_8}', '{contact_custom_field_9}', '{contact_custom_field_10}'],
                ],
            ],
            'items_pending' => [
                'name' => __('lang_v1.items_pending'),
                'extra_tags' => [
                    ['{business_name}', '{business_logo}'],
                    ['{order_ref_number}'],
                    ['{contact_business_name}', '{contact_name}', '{contact_custom_field_1}', '{contact_custom_field_2}', '{contact_custom_field_3}', '{contact_custom_field_4}', '{contact_custom_field_5}', '{contact_custom_field_6}', '{contact_custom_field_7}', '{contact_custom_field_8}', '{contact_custom_field_9}', '{contact_custom_field_10}'],
                ],
            ],

            'purchase_order' => [
                'name' => __('lang_v1.purchase_order'),
                'extra_tags' => [
                    ['{business_name}', '{business_logo}'],
                    ['{order_ref_number}'],
                    ['{contact_business_name}', '{contact_name}', '{contact_custom_field_1}', '{contact_custom_field_2}', '{contact_custom_field_3}', '{contact_custom_field_4}', '{contact_custom_field_5}', '{contact_custom_field_6}', '{contact_custom_field_7}', '{contact_custom_field_8}', '{contact_custom_field_9}', '{contact_custom_field_10}'],
                ],
            ],
        ];
    }

    public static function notificationTags()
    {
        return ['{contact_name}', '{invoice_number}', '{total_amount}',
            '{paid_amount}', '{due_amount}', '{business_name}', '{business_logo}', '{cumulative_due_amount}', '{due_date}', '{contact_business_name}', ];
    }

    public static function bookingNotificationTags()
    {
        return [
            ['{business_name}', '{business_logo}'],
            ['{table}', '{start_time}', '{end_time}', '{service_staff}', '{correspondent}'],
            ['{location}', '{location_name}', '{location_address}', '{location_email}', '{location_phone}', '{location_custom_field_1}', '{location_custom_field_2}', '{location_custom_field_3}', '{location_custom_field_4}'],
            ['{contact_name}', '{contact_custom_field_1}', '{contact_custom_field_2}', '{contact_custom_field_3}', '{contact_custom_field_4}', '{contact_custom_field_5}', '{contact_custom_field_6}', '{contact_custom_field_7}', '{contact_custom_field_8}', '{contact_custom_field_9}', '{contact_custom_field_10}'],
        ];
    }

    public static function defaultNotificationTemplates($business_id = null)
    {
        $notification_template_data = [
            [
                'business_id' => $business_id,
                'template_for' => 'new_sale',
                'email_body' => '<p>Dear {contact_name},</p>

                    <p>Your invoice number is {invoice_number}<br />
                    Total amount: {total_amount}<br />
                    Paid amount: {received_amount}</p>

                    <p>Thank you for shopping with us.</p>

                    <p>{business_logo}</p>

                    <p>&nbsp;</p>',
                'sms_body' => 'Dear {contact_name}, Thank you for shopping with us. {business_name}',
                'subject' => 'Thank you from {business_name}',
                'auto_send' => '0',
            ],

            [
                'business_id' => $business_id,
                'template_for' => 'payment_received',
                'email_body' => '<p>Dear {contact_name},</p>

                <p>We have received a payment of {received_amount}</p>

                <p>{business_logo}</p>',
                'sms_body' => 'Dear {contact_name}, We have received a payment of {received_amount}. {business_name}',
                'subject' => 'Payment Received, from {business_name}',
                'auto_send' => '0',
            ],
            [
                'business_id' => $business_id,
                'template_for' => 'payment_reminder',
                'email_body' => '<p>Dear {contact_name},</p>

                    <p>This is to remind you that you have pending payment of {due_amount}. Kindly pay it as soon as possible.</p>

                    <p>{business_logo}</p>',
                'sms_body' => 'Dear {contact_name}, You have pending payment of {due_amount}. Kindly pay it as soon as possible. {business_name}',
                'subject' => 'Payment Reminder, from {business_name}',
                'auto_send' => '0',
            ],
            [
                'business_id' => $business_id,
                'template_for' => 'new_booking',
                'email_body' => '<p>Dear {contact_name},</p>

                    <p>Your booking is confirmed</p>

                    <p>Date: {start_time} to {end_time}</p>

                    <p>Table: {table}</p>

                    <p>Location: {location}</p>

                    <p>{business_logo}</p>',
                'sms_body' => 'Dear {contact_name}, Your booking is confirmed. Date: {start_time} to {end_time}, Table: {table}, Location: {location}', 'subject' => 'Booking Confirmed - {business_name}',
                'auto_send' => '0',
            ],
            [
                'business_id' => $business_id,
                'template_for' => 'new_order',
                'email_body' => '<p>Dear {contact_name},</p>

                    <p>We have a new order with reference number {order_ref_number}. Kindly process the products as soon as possible.</p>

                    <p>{business_name}<br />
                    {business_logo}</p>',
                'sms_body' => 'Dear {contact_name}, We have a new order with reference number {order_ref_number}. Kindly process the products as soon as possible. {business_name}',
                'subject' => 'New Order, from {business_name}',
                'auto_send' => '0',
            ],
            [
                'business_id' => $business_id,
                'template_for' => 'payment_paid',
                'email_body' => '<p>Dear {contact_name},</p>

                    <p>We have paid amount {paid_amount} again invoice number {order_ref_number}.<br />
                    Kindly note it down.</p>

                    <p>{business_name}<br />
                    {business_logo}</p>',
                'sms_body' => 'We have paid amount {paid_amount} again invoice number {order_ref_number}.
                    Kindly note it down. {business_name}',
                'subject' => 'Payment Paid, from {business_name}',
                'auto_send' => '0',
            ],
            [
                'business_id' => $business_id,
                'template_for' => 'items_received',
                'email_body' => '<p>Dear {contact_name},</p>

                    <p>We have received all items from invoice reference number {order_ref_number}. Thank you for processing it.</p>

                    <p>{business_name}<br />
                    {business_logo}</p>',
                'sms_body' => 'We have received all items from invoice reference number {order_ref_number}. Thank you for processing it. {business_name}',
                'subject' => 'Items received, from {business_name}',
                'auto_send' => '0',
            ],
            [
                'business_id' => $business_id,
                'template_for' => 'items_pending',
                'email_body' => '<p>Dear {contact_name},<br />
                    This is to remind you that we have not yet received some items from invoice reference number {order_ref_number}. Please process it as soon as possible.</p>

                    <p>{business_name}<br />
                    {business_logo}</p>',
                'sms_body' => 'This is to remind you that we have not yet received some items from invoice reference number {order_ref_number} . Please process it as soon as possible.{business_name}',
                'subject' => 'Items Pending, from {business_name}',
                'auto_send' => '0',
            ],

            [
                'business_id' => $business_id,
                'template_for' => 'new_quotation',
                'email_body' => '<p>Dear {contact_name},</p>

                    <p>Your quotation number is {invoice_number}<br />
                    Total amount: {total_amount}</p>

                    <p>Thank you for shopping with us.</p>

                    <p>{business_logo}</p>

                    <p>&nbsp;</p>',
                'sms_body' => 'Dear {contact_name}, Thank you for shopping with us. {business_name}',
                'subject' => 'Thank you from {business_name}',
                'auto_send' => '0',
            ],
            [
                'business_id' => $business_id,
                'template_for' => 'purchase_order',
                'email_body' => '<p>Dear {contact_name},</p>

                    <p>We have a new purchase order with reference number {order_ref_number}. The respective invoice is attached here with.</p>

                    <p>{business_logo}</p>',
                'sms_body' => 'We have a new purchase order with reference number {order_ref_number}. {business_name}',
                'subject' => 'New Purchase Order, from {business_name}',
                'auto_send' => '0',
            ],
            [
                'business_id' => $business_id,
                'template_for' => 'project_update',
                'email_body' => '<div style="font-family:Arial,sans-serif;font-size:14px;color:#222;">
                    <h2 style="margin:0 0 10px;color:#1f4e79;">Project Update</h2>
                    <p style="margin:0 0 10px;">Hello Team,</p>
                    <p style="margin:0 0 12px;">A project update was recorded.</p>
                    <table cellpadding="8" cellspacing="0" border="1" style="border-collapse:collapse;border-color:#e5e7eb;width:100%;max-width:680px;">
                        <tr><td><strong>Project</strong></td><td>{project_name}</td></tr>
                        <tr><td><strong>Event</strong></td><td>{event_type}</td></tr>
                        <tr><td><strong>Updated by</strong></td><td>{actor_name}</td></tr>
                        <tr><td><strong>Time</strong></td><td>{event_time}</td></tr>
                    </table>
                </div>',
                'sms_body' => 'Project {project_name}: {event_type} by {actor_name} at {event_time}.',
                'subject' => '[Project Update] {event_type} - {project_name}',
                'auto_send' => '0',
            ],
            [
                'business_id' => $business_id,
                'template_for' => 'task_update',
                'email_body' => '<div style="font-family:Arial,sans-serif;font-size:14px;color:#222;">
                    <h2 style="margin:0 0 10px;color:#1f4e79;">Task Update</h2>
                    <p style="margin:0 0 10px;">Hello Team,</p>
                    <p style="margin:0 0 12px;">A task update was recorded in your project.</p>
                    <table cellpadding="8" cellspacing="0" border="1" style="border-collapse:collapse;border-color:#e5e7eb;width:100%;max-width:680px;">
                        <tr><td><strong>Project</strong></td><td>{project_name}</td></tr>
                        <tr><td><strong>Task</strong></td><td>{task_name}</td></tr>
                        <tr><td><strong>Event</strong></td><td>{event_type}</td></tr>
                        <tr><td><strong>Updated by</strong></td><td>{actor_name}</td></tr>
                        <tr><td><strong>Time</strong></td><td>{event_time}</td></tr>
                    </table>
                </div>',
                'sms_body' => 'Task {task_name} ({project_name}) updated: {event_type}.',
                'subject' => '[Task Update] {event_type} - {task_name}',
                'auto_send' => '0',
            ],
            [
                'business_id' => $business_id,
                'template_for' => 'ticket_update',
                'email_body' => '<div style="font-family:Arial,sans-serif;font-size:14px;color:#222;">
                    <h2 style="margin:0 0 10px;color:#1f4e79;">Ticket Update</h2>
                    <p style="margin:0 0 10px;">Hello Team,</p>
                    <p style="margin:0 0 12px;">A ticket update was recorded.</p>
                    <table cellpadding="8" cellspacing="0" border="1" style="border-collapse:collapse;border-color:#e5e7eb;width:100%;max-width:680px;">
                        <tr><td><strong>Project</strong></td><td>{project_name}</td></tr>
                        <tr><td><strong>Task</strong></td><td>{task_name}</td></tr>
                        <tr><td><strong>Ticket</strong></td><td>{ticket_title}</td></tr>
                        <tr><td><strong>Status</strong></td><td>{ticket_status}</td></tr>
                        <tr><td><strong>Event</strong></td><td>{event_type}</td></tr>
                        <tr><td><strong>Updated by</strong></td><td>{actor_name}</td></tr>
                        <tr><td><strong>Time</strong></td><td>{event_time}</td></tr>
                    </table>
                </div>',
                'sms_body' => 'Ticket {ticket_title} ({task_name}) status: {ticket_status}.',
                'subject' => '[Ticket Update] {event_type} - {ticket_title}',
                'auto_send' => '0',
            ],
            [
                'business_id' => $business_id,
                'template_for' => 'comment_update',
                'email_body' => '<div style="font-family:Arial,sans-serif;font-size:14px;color:#222;">
                    <h2 style="margin:0 0 10px;color:#1f4e79;">Comment Update</h2>
                    <p style="margin:0 0 10px;">Hello Team,</p>
                    <p style="margin:0 0 12px;">A new comment was added.</p>
                    <table cellpadding="8" cellspacing="0" border="1" style="border-collapse:collapse;border-color:#e5e7eb;width:100%;max-width:680px;">
                        <tr><td><strong>Project</strong></td><td>{project_name}</td></tr>
                        <tr><td><strong>Task</strong></td><td>{task_name}</td></tr>
                        <tr><td><strong>Comment</strong></td><td>{comment_text}</td></tr>
                        <tr><td><strong>By</strong></td><td>{actor_name}</td></tr>
                        <tr><td><strong>Time</strong></td><td>{event_time}</td></tr>
                    </table>
                </div>',
                'sms_body' => 'Comment added on {task_name} by {actor_name}.',
                'subject' => '[Comment Update] {task_name}',
                'auto_send' => '0',
            ],
            [
                'business_id' => $business_id,
                'template_for' => 'todo_assignment',
                'email_body' => '<div style="font-family:Arial,sans-serif;font-size:14px;color:#222;">
                    <h2 style="margin:0 0 10px;color:#1f4e79;">ToDo Assignment Update</h2>
                    <p style="margin:0 0 10px;">Hello,</p>
                    <p style="margin:0 0 12px;">A ToDo task has been assigned or updated.</p>
                    <table cellpadding="8" cellspacing="0" border="1" style="border-collapse:collapse;border-color:#e5e7eb;width:100%;max-width:680px;">
                        <tr><td><strong>Task ID</strong></td><td>{task_id}</td></tr>
                        <tr><td><strong>Task</strong></td><td>{task_name}</td></tr>
                        <tr><td><strong>Assigned by</strong></td><td>{assigned_by}</td></tr>
                        <tr><td><strong>Time</strong></td><td>{event_time}</td></tr>
                    </table>
                </div>',
                'sms_body' => 'ToDo {task_id}: {task_name} assigned by {assigned_by}.',
                'subject' => '[ToDo Notification] Task assignment update',
                'auto_send' => '0',
            ],
            [
                'business_id' => $business_id,
                'template_for' => 'leave_request',
                'email_body' => '<div style="font-family:Arial,sans-serif;font-size:14px;color:#222;">
                    <h2 style="margin:0 0 10px;color:#1f4e79;">New Leave Request</h2>
                    <p style="margin:0 0 10px;">Hello HR Team,</p>
                    <p style="margin:0 0 12px;">A new leave request has been submitted.</p>
                    <table cellpadding="8" cellspacing="0" border="1" style="border-collapse:collapse;border-color:#e5e7eb;width:100%;max-width:680px;">
                        <tr><td><strong>Employee</strong></td><td>{employee_name}</td></tr>
                        <tr><td><strong>Reference No</strong></td><td>{ref_no}</td></tr>
                        <tr><td><strong>From</strong></td><td>{start_date}</td></tr>
                        <tr><td><strong>To</strong></td><td>{end_date}</td></tr>
                        <tr><td><strong>Status</strong></td><td>{status}</td></tr>
                        <tr><td><strong>Time</strong></td><td>{event_time}</td></tr>
                    </table>
                </div>',
                'sms_body' => 'Leave request {ref_no} by {employee_name} ({start_date} to {end_date}).',
                'subject' => '[Leave Request] New leave application',
                'auto_send' => '0',
            ],
        ];

        return $notification_template_data;
    }
}
