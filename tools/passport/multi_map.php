<!-- Load the map library with markers-->
<link rel="stylesheet" href="/easy_gdb/js/leaflet/leaflet.css">
<script src="/easy_gdb/js/leaflet/leaflet.js"></script>
<link rel="stylesheet" href="/easy_gdb/js/leaflet/MarkerCluster.css">
<link rel="stylesheet" href="/easy_gdb/js/leaflet/MarkerCluster.Default.css">
<script src="/easy_gdb/js/leaflet/leaflet.markercluster.js"></script>


<!-- <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster/dist/MarkerCluster.css" />
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster/dist/MarkerCluster.Default.css" />
<script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet.markercluster/dist/leaflet.markercluster.js"></script> -->

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">


<!-- ALL GERMPLASM PRINTED ON A MAP-->

<?php
  
  // Array to store species and their respective total counts
  $species_count = [];

  // Array with all data map 
  $all_data_map = [];
 
  foreach ($subdir_name as $species) {
    //echo "species: $species<br>"; 
    $rows= [];

    //----- get info from passport.json of each species
    if ( file_exists("$passport_path/$species/passport.json") ) {
      $pass_json_file = file_get_contents("$passport_path/$species/passport.json");
      $pass_hash = json_decode($pass_json_file, true);

      $passport_file = $pass_hash["passport_file"];
      $unique_link = $pass_hash["acc_link"];
      // $map_array = $pass_hash["map_columns"];

    
      //to convert column index to natural, starting in 1 instead of 0
      // foreach($map_array as &$val) {
      //   $val -= 1;
      // }
      
      $full_passport_path = "$passport_path/$species/$passport_file";
      //echo "<b>full_passport_path</b>: $full_passport_path<br>";


      // Get germplasm info to print the map
      if ($passport_file) {
        if(file_exists($full_passport_path) ) {
          //echo "FILE EXISTS<br>";
          //echo "passport_file: $passport_file<br>";
          $file_header = "";
            
           $tab_file = file($full_passport_path);

          // get header array by columns
          $file_header = trim(array_shift($tab_file) );
          $header_cols = explode("\t", $file_header);
          
        //--- get acc_id, latitude,longitude, country name and country code index from passport file----
          foreach($header_cols as $index => $col_name) {
            if (in_array($col_name, ["$unique_link","Latitude","Longitude","Country","Country code"])) {
              $map_array[] = $index;
            }
          }

      //if (in_array(strtolower($col_name), array_map('strtolower',["$unique_link","Latitude","Longitude","Country","Country code"]))) {

      // --------------------------------------------------------------------------------------------
          
          foreach($tab_file as $row_count => $line) {
            $columns = explode("\t", $line);
            $row_data = [];

            foreach($columns as $col_index => $col) {
              if(in_array($col_index,$map_array) ) {
                $row_data[$header_cols[$col_index] ] = $col;
              } // end in_array
            } // end foreach columns

            $rows[] = $row_data;

          } //close foreach line

        $total_rows = count($rows);
        //echo "<b>Total $species</b>:$total_rows<br>";

        // Add species ant its total_rows
        $species_count[$species] = $total_rows;


        // Read country_coordinates.txt
        $country_coords_file = "$root_path/easy_gdb/tools/passport/country_coordinates.txt";
        $country_coords = [];

        if (file_exists($country_coords_file) ) {
          $lines = file($country_coords_file, FILE_IGNORE_NEW_LINES);

          foreach ($lines as $line){
              $cols = explode ("\t", $line);
              $latitude = $cols[4];
              $longitude = $cols[5];
              $country_name_coords[$cols[0]] = ['latitude' => $latitude, 'longitude' => $longitude];
              $country_code_coords[$cols[2]] = ['latitude' => $latitude, 'longitude' => $longitude];
          }
        }

        $data_map = []; //  keep data for Javascript

        // Iterate $rows by rows
        foreach ($rows as $row){
          if(isset($row["$unique_link"])){
          $acc = $row["$unique_link"];
          }

          $country = isset($row["Country"]) ? $row["Country"] : null;
          $country_code = isset($row["Country code"]) ? $row["Country code"] : null;
          
          if(isset($row["Latitude"])){
            $latitude = $row["Latitude"];
          } else {
            $latitude = null;
            $row["Latitude"] = null;
          }
          if(isset($row["Longitude"])){
            $longitude = $row["Longitude"];
          } else {
            $longitude = null;
            $row["Longitude"] = null;
          }

        // Verify if lat and long are empty
        if (empty($latitude) || empty($longitude)){
          $country_coords = !empty($country) ? [$country_name_coords, $country] : [$country_code_coords,$country_code];
            foreach($country_coords[0] as $country_name =>$coords){
              // echo "Comparing $country_name with $country_coords[1]<br>";
              if(strnatcasecmp($country_coords[1], $country_name) === 0){
                $latitude = $coords['latitude'];
                $longitude = $coords['longitude'];
                break;
              }
            }
          }

        // Store data in $data_map
        if (!empty($latitude) && !empty($longitude)){
          $data_map[] = [
              'acc' => $acc,
              'country' => $country,
              'country_code' => $country_code,
              'latitude' => $latitude,
              'longitude' => $longitude,
              'trait' => 'default', 
              'species' => $species
          ];
        }
        //print_r($data_map);

      } // end foreach rows

        // Unify array data of map
        $all_data_map = array_merge($all_data_map, $data_map);

        //Personalized marker
        $marker_path = "$images_path/map_labels/";

        } // close if file_exists $full_passport_path
      } // close if ($passport_file){}
    } // close if file_exists passport.json 

    // Sort species by total_counts - descending order
    arsort($species_count); 

  } // close foreach $species

  foreach ($species_count as $species => $total) {
    //echo "<b>$species</b>: $total<br>"; // Print species sorted
  }
  // Convert data to JSON - to use it in Javascript
  //$json_species_count = json_encode($species_count); // in view_subdirectories
  $json_data_map = json_encode($all_data_map);
  //echo "json_data_map. $json_data_map<br>"; // funciona

  
  if (!empty($passport_path) && $show_map ) {
    echo "<div class=\"p-1 my-1 bg-secondary text-white\"><center><h1><i class=\"fa-solid fa-location-crosshairs\"></i><b> Explore the map </b></h1></center></div><div class=\"p-7 my-3 border\">";
    echo "<div id=\"map\" style=\"height: 600px;\"></div></div>";
  }
?>

<script>
  const data = <?php echo $json_data_map; ?>;
  markersPath = '<?php echo $marker_path; ?>';

  function getIcon(species, trait) {
    trait = 'default';

    var iconUrl = `${species}_${trait}.png`;

    return new L.Icon({
        iconUrl: markersPath + iconUrl,
        iconSize: [25, 25],
        iconAnchor: [12, 12],
    });
  }

  var map = L.map('map', {scrollWheelZoom: false}).setView([0, 0], 2);
  
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'}).addTo(map);

  var markers = L.markerClusterGroup();

  data.forEach(item => {
      if (item.latitude && item.longitude) {
          var icon = getIcon(item.species, item.trait);
          var marker = L.marker([item.latitude, item.longitude], {icon: icon});
        if (item.country) {
          var markerLabel = `<b>Acc ID:</b> <a target="_blank" href="03_passport_and_phenotype.php?pass_dir=${item.species}&acc_id=${item.acc}">${item.acc}</a><br><b>Country:</b> ${item.country}`;
        }else
        { if (item.country_code) {
          var markerLabel = `<b>Acc ID:</b> <a target="_blank" href="03_passport_and_phenotype.php?pass_dir=${item.species}&acc_id=${item.acc}">${item.acc}</a><br><b>Country code:</b> ${item.country_code}`;
          }
        }
          // console.log("<?php //echo $pass_dir; ?>");
          marker.bindPopup(markerLabel);
          markers.addLayer(marker);
      }
  });

  map.addLayer(markers);

// Function to adjust map view to fit markers
function adjustMap() {
  if (markers.getLayers().length === 0) return; // No markers
  map.invalidateSize(true); // Force a map update
    map.fitBounds(markers.getBounds(), { padding: [50, 50], maxZoom: 3, minZoom: 3 }); // center map on markers with padding
}

// Adjust map when it's ready and when the window is resized
map.whenReady(function() {
  setTimeout(adjustMap, 150);
});

// Adjust map when the window is resized
window.addEventListener('resize', function() {
  setTimeout(adjustMap, 150);
});



</script>
