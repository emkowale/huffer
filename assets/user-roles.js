jQuery(function($){
  var cfg=window.hufferUserRoles||null;
  if(!cfg) return;

  var $select=$("#role");
  if(!$select.length) return;

  var roleOptions=[];
  $select.find("option").each(function(){
    var value=String($(this).attr("value")||"");
    if(!value) return;
    roleOptions.push({value:value,label:$(this).text()});
  });
  if(!roleOptions.length) return;

  var selected={};
  (cfg.selectedRoles||[]).forEach(function(role){
    if(role) selected[role]=true;
  });
  if(!Object.keys(selected).length && $select.val()){
    selected[$select.val()]=true;
  }

  var implications=cfg.implications||{};
  var $row=$select.closest("tr");
  if(!$row.length) return;

  $row.find("th label, th").first().text(cfg.label||"Roles");
  var $cell=$row.find("td").first();
  if(!$cell.length) return;

  var $box=$("<fieldset class='huffer-roles-box' />");
  roleOptions.forEach(function(opt){
    var inputId="huffer-role-"+opt.value.replace(/[^a-z0-9_-]/gi,"");
    var $item=$("<label class='huffer-role-item' />");
    var $input=$("<input type='checkbox' name='huffer_roles[]'>")
      .attr("id",inputId)
      .attr("value",opt.value);
    if(selected[opt.value]) $input.prop("checked",true);
    $item.append($input).append(" "+opt.label);
    $box.append($item);
  });

  $cell.prepend($box);
  $select.css("display","none");

  var description=String(cfg.description||"Select one or more roles.");
  if($cell.find("p.description").length){
    $cell.find("p.description").first().text(description);
  }else{
    $cell.append($("<p class='description' />").text(description));
  }

  function orderedSelectedFromSet(set){
    var list=[];
    roleOptions.forEach(function(opt){
      if(set[opt.value]) list.push(opt.value);
    });
    return list;
  }

  function expandSelection(inputRoles){
    var set={};
    inputRoles.forEach(function(role){
      if(role) set[role]=true;
    });

    var selectAllRole=String(cfg.selectAllRole||"administrator");
    if(set[selectAllRole]){
      roleOptions.forEach(function(opt){
        set[opt.value]=true;
      });
    }

    var changed=true;
    while(changed){
      changed=false;
      Object.keys(set).forEach(function(role){
        (implications[role]||[]).forEach(function(dep){
          if(!set[dep]){
            set[dep]=true;
            changed=true;
          }
        });
      });
    }
    return set;
  }

  function syncRoles(){
    var requested=[];
    $box.find("input:checked").each(function(){
      requested.push(this.value);
    });

    if(!requested.length){
      var fallback=String($select.val()||roleOptions[0].value);
      requested=[fallback];
    }

    var expanded=expandSelection(requested);
    $box.find("input").each(function(){
      $(this).prop("checked", !!expanded[this.value]);
    });

    var ordered=orderedSelectedFromSet(expanded);
    if(ordered.length){
      $select.val(ordered[0]);
    }
  }

  $box.on("change","input[type='checkbox']",syncRoles);
  syncRoles();
});
