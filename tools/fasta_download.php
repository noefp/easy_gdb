<?php include realpath('../header.php'); ?>
<?php include realpath('modal.html'); ?>

<div class="margin-20">
  <a class="float-right" href="/easy_gdb/help/04_sequence_extraction.php" target="_blank"><i class='fa fa-info' style='font-size:20px;color:#229dff'></i> Help</a>
</div>
<br>

<h1 class="text-center">Sequence Extraction <i class="fas fa-download" style="color:#555"></i></h1>
<br>
<div class="form margin-20 tool-container" style="margin:auto">

  <?php
    if (isset($multiple_blast_db) && $multiple_blast_db) {
      $multiple_blast_db = 1;
      echo "<form id=\"download_fasta_form\" action=\"blast/blastdbcmd_multiple.php\" method=\"post\">";
    } else {
      $multiple_blast_db = 0;
      echo "<form id=\"download_fasta_form\" action=\"blast/blastdbcmd_single.php\" method=\"post\">";
    }
  ?>

  <div class="sequence_attr">
    <label for="txtDownloadGenes">Paste a list of gene IDs</label>
    <textarea class="form-control" id="txtDownloadGenes" rows="8" name="gids"><?php echo htmlspecialchars((string) ($input_gene_list ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></textarea>
  </div>
  <br>

  <div class="form-group">
    <div class="row">
      <?php include_once 'blast/blast_dbs_select.php';?>
    </div>
  </div>

  <?php if ($multiple_blast_db):
    //Hidden input to store selected databases
    echo "<input type=\"hidden\" name=\"selected_dbs\" id=\"selected_dbs\" value=\"\">";
    endif; 
  ?>

  <div class="text-right">
    <button class="button btn btn-info" id="btnSend" type="submit" form="download_fasta_form" formmethod="post">Download</button>
  </div>
</form>
      
</div>
<br>

<?php include realpath('../footer.php'); ?>


<style>
  .margin-20 {
    margin: 20px;
  }
</style>


<script>
  var multiple_blast_db = <?php echo $multiple_blast_db; ?>;

  if (!multiple_blast_db) {
    $(document).ready(function () {

      $('#download_fasta_form').submit(function () {
        var gene_lookup_input = $('#txtDownloadGenes').val();
        var gene_count = (gene_lookup_input.match(/\n/g)||[]).length

        // alert("gene_lookup_input: "+gene_lookup_input+", gene_count: "+gene_count);

        //check input genes from gene lookup before sending form
        var max_input = "<?php echo (int) (!empty($max_extract_seq_input) ? $max_extract_seq_input : 1000); ?>";
        
        if (!max_input) {
          max_input = 1000;
        }
        
        if (gene_count > max_input) {
            // alert("A maximum of "+max_input+" sequences can be provided as input, your input has: "+gene_count);
            $("#search_input_modal").html("A maximum of "+max_input+" sequences can be provided as input, your input has: "+gene_count);
            $('#no_gene_modal').modal();
            return false;
        }

        if ((gene_count == 0) && (gene_lookup_input == "") ) {
            // alert("A maximum of "+max_input+" sequences can be provided as input, your input has: "+gene_count);
            $("#search_input_modal").html("No gene IDs were provided as input");
            $('#no_gene_modal').modal();
            return false;
        }


        return true;
      });

    });
  }
</script>


<script>
  var multiple_blast_db = <?php echo $multiple_blast_db; ?>;
  
  if (multiple_blast_db) {
    $(document).ready(function () {

      $('#download_fasta_form').submit(function () {
        // Collect selected databases
        var selectedDbs = [];
        $('input[name="blast_db[]"]:checked').each(function () {
          selectedDbs.push($(this).val());
        });

        if (selectedDbs.length === 0) {
          alert("Please select at least one database.");
          return false;
        }

        // Update the hidden input with selected database names
        $('#selected_dbs').val(selectedDbs.join(','));
        
        var gene_lookup_input = $('#txtDownloadGenes').val();
        var gene_count = (gene_lookup_input.match(/\n/g)||[]).length;

        // Check input genes from gene lookup before sending form
        var max_input = "<?php echo (int) (!empty($max_extract_seq_input) ? $max_extract_seq_input : 1000); ?>";
        if (!max_input) {
          max_input = 1000;
        }
        
        if (gene_count > max_input) {
            alert("A maximum of " + max_input + " sequences can be provided as input, your input has: " + gene_count);
            return false;
        }

        return true;
      });

    });
  }
</script>
