@if(auth()->check() && session()->pull('show_birthday_popup'))
<div class="modal fade" id="birthday_greeting_modal" tabindex="-1" role="dialog" aria-labelledby="birthdayGreetingTitle">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 460px;">
        <div class="modal-content" style="border-radius: 16px; overflow: hidden; border: none; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25);">
            <div style="background: linear-gradient(135deg, #245b80 0%, #f5365c 100%); padding: 28px 24px 22px; text-align: center; color: #ffffff; position: relative;">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #ffffff; opacity: 0.9; position: absolute; right: 16px; top: 14px;">
                    <span aria-hidden="true">&times;</span>
                </button>
                <div style="width: 64px; height: 64px; margin: 0 auto 12px; border-radius: 50%; background: rgba(255, 255, 255, 0.2); display: flex; align-items: center; justify-content: center; font-size: 28px;">
                    <i class="fas fa-birthday-cake"></i>
                </div>
                <h3 id="birthdayGreetingTitle" style="margin: 0; font-weight: 700; font-size: 22px;">
                    Happy Birthday, {{ auth()->user()->first_name }}!
                </h3>
            </div>
            <div class="modal-body" style="padding: 24px; text-align: center; background: #ffffff;">
                <p style="font-size: 15px; line-height: 1.6; color: #334155; margin-bottom: 18px;">
                    Wishing you a wonderful birthday filled with happiness, good health, and continued success from everyone at
                    <strong>{{ session('business.name') ?: config('app.name') }}</strong>!
                </p>
                <button type="button" class="btn btn-primary" data-dismiss="modal" style="padding: 8px 26px; font-weight: 600; border-radius: 8px;">
                    Thank You!
                </button>
            </div>
        </div>
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function() {
        $('#birthday_greeting_modal').modal('show');
    });
</script>
@endif
