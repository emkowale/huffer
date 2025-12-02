jQuery(function($){
  $("form.huffer-range input[type=date]").on("change",function(){$(this).closest("form").submit();});
});
