(function(){
    $(function(){
        $.getJSON('../controller/get_type_ouvrage_list.php', function(res){
            if(res.success && Array.isArray(res.types)){
                var items = res.types.map(function(t){
                    return { label: t.libelle, value: t.libelle };
                });
                $('#type_ouvrage_autocomplete').autocomplete({
                    source: items,
                    minLength: 0,
                    select: function(event, ui){
                        $('#type_ouvrage').val(ui.item.value);
                    },
                    change: function(event, ui){
                        if(!ui.item){
                            $('#type_ouvrage').val($(this).val());
                        }
                    }
                });
            } else {
                console.error(res.message || 'Impossible de charger les types d\'ouvrage');
            }
        }).fail(function(){
            console.error('Erreur lors du chargement de la liste des types d\'ouvrage');
        });
    });
})();