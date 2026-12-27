(function($){
'use strict';
$(function(){
    let activeTimer=null;
    let requestLock=false;
    const CLICK_LOCK_TIME=3000;

    function startTimer($container,seconds){
        stopTimer();
        let remaining=parseInt(seconds,10);
        if(!remaining||remaining<=0) return;
        const $timer=$container.find('.yktqb-timer-row span');
        function update(){ const m=Math.floor(remaining/60); const s=remaining%60; $timer.text((m<10?'0'+m:m)+':'+(s<10?'0'+s:s)); }
        update();
        activeTimer=setInterval(function(){ remaining--; if(remaining<=0){ stopTimer(); $timer.text('00:00'); $container.find('.yktqb-submit').prop('disabled',true).text('زمان تمام شد'); return;} update(); },1000);
    }
    function stopTimer(){ if(activeTimer) clearInterval(activeTimer); activeTimer=null; }
    function clearMessages($container){
        $container.find('.yktqb-field-error').removeClass('yktqb-field-error');
        $container.find('.yktqb-field-error-msg').remove();
        $container.find('.yktqb-msg').removeClass('yktqb-success yktqb-error').hide().html('');
        $container.find('.yktqb-default-msg').show();
    }
    function showFieldError($field,msg){
        if(!$field.length) return;
        $field.addClass('yktqb-field-error');
        $('<div class="yktqb-field-error-msg" style="color:#c00;font-size:13px;margin-top:4px;">'+msg+'</div>').insertAfter($field);
    }
    function showMessage($container,msg,type){
        const $msg=$container.find('.yktqb-msg');
        if(!$msg.length) return;
        $container.find('.yktqb-default-msg').hide();
        $msg.removeClass('yktqb-success yktqb-error').addClass(type==='success'?'yktqb-success':'yktqb-error').html(msg).show();
    }

    function openForm($btn){
        if($btn.prop('disabled')) return;
        const inline=String($btn.data('inline'))==='1';
        const $container=inline?$btn.closest('.yktqb-inline'):$('#yktqb_overlay');
        if(!$container.length) return;

        $btn.prop('disabled',true);
        setTimeout(()=>{$btn.prop('disabled',false);},800);

        if(!inline){ $container.appendTo('body').fadeIn(200); $('body').addClass('no-scroll'); }
        else{ $container.show().addClass('yktqb-active'); }

        clearMessages($container);

        const pid=$btn.data('pid');
        const name=$btn.data('name')||'';
        const regular=parseFloat($btn.data('regular'))||0;
        const sale=parseFloat($btn.data('price'))||0;
        const discount=parseFloat($btn.data('discount'))||0;
        const downPay=parseFloat($btn.data('down-payment'))||0;
        const qty=$btn.data('qty')||1;
        const time=parseInt($btn.data('time')||0,10);

        $container.find('[name="yktqb_pid"]').val(pid);
        $container.find('[name="yktqb_qty"]').val(qty);
        $container.find('[name="yktqb_time_left"]').val(time);
        $container.find('.yktqb-product-title').text(name);

        // قیمت‌ها
        let html='';
        if(discount>0&&regular>0){ 
            html+='<span class="yktqb-regular">'+regular.toLocaleString()+' تومان</span>'; 
            if(sale>0) html+='<span class="yktqb-sale">'+sale.toLocaleString()+' تومان</span>'; 
            html+='<div class="yktqb-discount">'+discount+'٪ تخفیف</div>'; 
        } else { 
            html+='<span class="yktqb-sale">'+(sale>0?sale:regular).toLocaleString()+' تومان</span>'; 
        }
        if(downPay>0) html+='<div class="yktqb-downpay"><strong>'+downPay.toLocaleString()+'</strong> پیش پرداخت</div>';
        $container.find('.yktqb-prices').html(html);

        // انتخاب گزینه‌ها
        const saleOptions=($btn.data('select-options')||'').split(',').map(o=>o.trim()).filter(o=>o!=='');
        const $select=$container.find('[name="payment_option"]');
        if(saleOptions.length){
            $select.empty();
            saleOptions.forEach(opt => $select.append('<option value="'+opt+'">'+opt+'</option>'));
            $select.closest('label').show();
            $select.show();
        } else {
            $select.empty();
            $select.closest('label').hide();
            $select.hide();
        }

        if(time>0){ $container.find('.yktqb-timer-row').show(); startTimer($container,time); }
        else{ stopTimer(); $container.find('.yktqb-timer-row').hide(); }
    }

    function closeForm($container){ if(!$container.length) return; $container.fadeOut(200).removeClass('yktqb-active'); $('body').removeClass('no-scroll'); stopTimer(); }

    function sendOrder($btn){
        if(requestLock||$btn.prop('disabled')) return;
        const $container=$btn.closest('.yktqb-overlay, .yktqb-inline');
        if(!$container.length) return;
        clearMessages($container);

        const data={
            action:'yktqb_create_order',
            product_id:$container.find('[name="yktqb_pid"]').val(),
            qty:$container.find('[name="yktqb_qty"]').val(),
            first_name:$container.find('[name="first_name"]').val(),
            last_name:$container.find('[name="last_name"]').val(),
            phone:$container.find('[name="phone"]').val(),
            national_code:$container.find('[name="national_code"]').val(),
            payment_option:$container.find('[name="payment_option"]').val(),
            repayment_period:$container.find('[name="repayment_period"]').val(),
            down_payment_percentage:$container.find('[name="down_payment_percentage"]').val()
        };

        let hasError=false;
        if(!data.first_name){ showFieldError($container.find('[name="first_name"]'),'نام الزامی است.'); hasError=true; }
        if(!data.last_name){ showFieldError($container.find('[name="last_name"]'),'نام خانوادگی الزامی است.'); hasError=true; }
        if(!/^0?9\d{9}$/.test(data.phone)){ showFieldError($container.find('[name="phone"]'),'شماره موبایل معتبر نیست.'); hasError=true; }
        if(!/^[0-9]{10}$/.test(data.national_code)){ showFieldError($container.find('[name="national_code"]'),'کد ملی باید ۱۰ رقم باشد.'); hasError=true; }

        if(hasError){ showMessage($container,'لطفاً خطاهای فرم را اصلاح کنید.','error'); return; }
        if(!YKTQBW||!YKTQBW.ajax_url){ showMessage($container,'خطای ارتباط با سرور.','error'); return; }

        requestLock=true;
        $btn.prop('disabled',true);
        setTimeout(()=>{requestLock=false; $btn.prop('disabled',false);},CLICK_LOCK_TIME);

        $container.find('.yktqb-loader').show();
        $.post(YKTQBW.ajax_url,data)
        .done(function(res){
            $container.find('.yktqb-loader').hide();
            if(res && res.success){
                showMessage($container,res.data.message,'success');
                if(res.data.payment_url) showMessage($container,res.data.message+'<br><a href="'+res.data.payment_url+'" target="_blank">پرداخت</a>','success');
                return;
            }
            if(res && res.data && res.data.fields){
                $.each(res.data.fields,function(field,msg){
                    showFieldError($container.find('[name="'+field+'"]'),msg);
                });
            }
            showMessage($container,res.data.message||'خطا در ثبت سفارش.','error');
        })
        .fail(function(){
            $container.find('.yktqb-loader').hide();
            showMessage($container,'خطای شبکه یا سرور.','error');
        });
    }

    $(document).on('click','.yktqb-btn-main',function(e){ e.preventDefault(); openForm($(this)); });
    $(document).on('click','[data-yktqb-close]',function(e){ e.preventDefault(); closeForm($(this).closest('.yktqb-overlay, .yktqb-inline')); });
    $(document).on('click','.yktqb-overlay',function(e){ if(e.target===this) closeForm($(this)); });
    $(document).on('keydown',function(e){ if(e.key==='Escape') closeForm($('.yktqb-overlay:visible')); });
    $(document).on('click','.yktqb-submit',function(e){ e.preventDefault(); sendOrder($(this)); });
});
})(jQuery);
