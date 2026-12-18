<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\City;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AreaSeeder extends Seeder
{
    public function run(): void
    {
        $city = City::where('slug', 'riyadh')->firstOrFail();

        // name, aliases, latitude, longitude
        // Coordinates represent approximate area centers.

        $areas = [

            // ==============================
            // CENTRAL RIYADH
            // ==============================

            ['Ad Dirah', ['Dirah', 'Deerah', 'Al Dirah', 'Dira'], 24.6313, 46.7151],
            ['Al Batha', ['Batha', 'Bathaa'], 24.6350, 46.7150],
            ['Al Amal', ['Amal'], 24.6600, 46.7020],
            ['Al Fouta', ['Al Futah', 'Fouta', 'Futa'], 24.6425, 46.7092],
            ['Al Murabba', ['Murabba', 'Murabba Palace'], 24.6580, 46.7110],
            ['Al Wizarat', ['Wizarat', 'Al Wazarat'], 24.6700, 46.7108],
            ['Al Dhubbat', ['Dhubat', 'Al Dhubat', 'Dhubbat'], 24.6700, 46.7080],
            ['Al Malaz', ['Malaz'], 24.6647, 46.7353],
            ['Jarir', ['Al Jarir'], 24.6770, 46.7200],
            ['Al Faruq', ['Faruq', 'Al Farouq'], 24.6800, 46.7300],
            ['Al Rabwah', ['Rabwah', 'Ar Rabwah', 'Al Rabwa'], 24.6850, 46.7450],
            ['Al Zahra', ['Zahra', 'Az Zahra', 'Al Zahraa'], 24.6750, 46.7550],
            ['Al Safa', ['Safa'], 24.6900, 46.7450],
            ['Al Salihiyah', ['Salihiyah', 'Saleheya'], 24.6280, 46.7250],
            ['Ghubairah', ['Ghubaira', 'Al Ghubairah', 'Ghubera'], 24.6230, 46.7280],
            ['Al Mikal', ["Mi'kal", 'Mikal'], 24.6100, 46.7050],
            ['Al Manfuhah', ['Manfuhah', 'Manfouha', 'Manfuha', 'Manfoha'], 24.5850, 46.7250],
            ['New Manfuhah', ['Manfuhah Al Jadidah', 'New Manfuha'], 24.5700, 46.7400],
            ['Al Margab', ['Margab', 'Murqab', 'Marqab'], 24.6359, 46.7239],
            ['Thulaim', ['Thulaym', 'Al Thulaim'], 24.6500, 46.7000],
            ['Al Doho', ['Doho', 'Al Daho', 'Dhaho'], 24.6280, 46.7120],
            ['Al Jaradiyah', ['Jaradiyah', 'Jardiyah', 'Al Jardiyah'], 24.6155, 46.6991],
            ['Al Ulaysha', ['Ulaysha', 'Ulaisha', 'Al Ulaisha'], 24.6250, 46.7050],
            ['Al Wisham', ['Wisham', 'Al Washam'], 24.6350, 46.6800],
            ['Umm Salim', ['Um Salim', 'Umm Sulaim', 'Um Sulaim'], 24.6400, 46.6850],
            ['Al Siyah', ['Siyah', 'As Siyah'], 24.6100, 46.6600],
            ['Al Nasiriyah', ['Nasiriyah', 'An Nasiriyah'], 24.6150, 46.6900],
            ['Al Namudhajiyah', ['Namudhajiyah', 'Namozajiyah'], 24.6000, 46.6700],
            ['Al Mutamarat', ['Mutamarat', 'Al Mu’tamarat'], 24.7050, 46.6400],
            ['Al Maather', ['Maather', 'Al Maazar', 'Maazar'], 24.6650, 46.6700],

            // ==============================
            // NORTH RIYADH
            // ==============================

            ['Olaya', ['Al Olaya', 'Ulaya'], 24.6950, 46.6850],
            ['Al Wurud', ['Wurud', 'Al Worood'], 24.7050, 46.6800],
            ['As Sulaymaniyah', ['Sulaimaniyah', 'Sulaymaniyah', 'Al Sulaimaniyah'], 24.7070, 46.7000],
            ['King Fahd District', ['King Fahd', 'Al Malik Fahd'], 24.7250, 46.6650],
            ['King Abdullah District', ['King Abdullah', 'Al Malik Abdullah'], 24.7350, 46.7000],
            ['King Abdulaziz District', ['King Abdulaziz', 'Al Malik Abdulaziz'], 24.7150, 46.7050],
            ['Al Wahah', ['Wahah', 'Al Waha'], 24.7550, 46.6850],
            ['Salahuddin', ['Salah Al Din', 'Salahaddin'], 24.7400, 46.6750],
            ['Al Mursalat', ['Mursalat'], 24.7350, 46.6850],
            ['An Nuzhah', ['Nuzhah', 'Al Nuzha'], 24.7550, 46.7100],
            ['Al Mughrizat', ['Mughrizat', 'Al Maghrizat', 'Maghrazat'], 24.7600, 46.6950],
            ['Al Izdihar', ['Izdihar'], 24.7450, 46.6650],
            ['At Taawun', ['Taawun', 'Al Taawun'], 24.7450, 46.6800],
            ['Al Masiaf', ['Masiaf', 'Al Masyaf', 'Masyaf', 'As Masiaf'], 24.7750, 46.6900],
            ['Al Rahmaniyah', ['Rahmaniyah', 'Al Rahmaniya'], 24.7000, 46.6750],
            ['Al Malqa', ['Malqa'], 24.8080, 46.6000],
            ['Hittin', ['Hitteen', 'Hettin'], 24.7620, 46.5850],
            ['Al Yasmin', ['Yasmin', 'Al Yasmeen', 'Yasmeen'], 24.8280, 46.6500],
            ['Al Narjis', ['Narjis', 'An Narjis', 'Narjes'], 24.8550, 46.6600],
            ['Al Aqiq', ['Aqiq', 'Al Aqeeq', 'Aqeeq'], 24.7450, 46.6250],
            ['Al Wadi', ['Wadi', 'Al Wadi District'], 24.7780, 46.6100],
            ['Al Ghadir', ['Ghadir', 'Al Ghadeer', 'Ghadeer'], 24.7750, 46.6600],
            ['An Nafal', ['Nafal', 'Al Nafil', 'Nafil'], 24.7801, 46.6737],
            ['As Sahafah', ['Sahafah', 'Al Sahafa', 'Sahafa'], 24.8000, 46.6550],
            ['Ar Rabi', ['Rabi', "Ar Rabi'", 'Al Rabie', 'Rabea'], 24.7850, 46.6700],
            ['An Nada', ['Nada', 'Al Nada'], 24.8050, 46.6900],
            ['Al Qirawan', ['Qirawan', 'Al Qayrawan', 'Qairawan'], 24.8200, 46.5800],
            ['Al Nakheel', ['Nakheel', 'An Nakheel'], 24.7380, 46.6400],
            ['Al Mohammadiyah', ['Muhammadiyah', 'Al Muhammadiyah', 'Mohammadiyah'], 24.7300, 46.6600],
            ['Al Muruj', ['Muruj', 'Al Murooj', 'Murooj'], 24.7600, 46.6550],
            ['Al Khair', ['Khair', 'Al Khayr'], 24.8700, 46.6200],
            ['Al Falah', ['Falah'], 24.8550, 46.7150],
            ['Banban', ['Ban Ban', 'Bunban'], 24.9350, 46.6450],
            ['Imam University', ['Imam Mohammad Ibn Saud University', 'IMSIU'], 24.8150, 46.7000],
            ['KAFD', ['King Abdullah Financial District'], 24.7630, 46.6400],
            ['Diriyah', ['Ad Diriyah', "Dir'iyah", 'Diriya'], 24.7350, 46.5750],
            ['Irqah', ['Irqa', 'Ergah', 'Uraqah'], 24.6870, 46.5820],
            ['Diplomatic Quarter', ['DQ', 'Al Hayy Al Dublomasi', 'Diplomatic Area'], 24.6800, 46.6200],

            // ==============================
            // EAST RIYADH
            // ==============================

            ['Al Rawdah', ['Rawdah', 'Al Rawda'], 24.7300, 46.7650],
            ['Al Andalus', ['Andalus', 'Al Andalous'], 24.7250, 46.7900],
            ['King Faisal District', ['King Faisal', 'Al Malik Faisal'], 24.7750, 46.7950],
            ['Al Quds', ['Quds', 'Al Qods'], 24.7600, 46.8100],
            ['Al Hamra', ['Hamra', 'Al Hamraa'], 24.7400, 46.7750],
            ['Ash Shuhada', ['Shuhada', 'Al Shuhada'], 24.7600, 46.7800],
            ['Al Gharnatah', ['Gharnata', 'Granada', 'Al Ghirnatah'], 24.7800, 46.7900],
            ['Al Qurtubah', ['Qurtubah', 'Qurtuba', 'Cordoba'], 24.8000, 46.7500],
            ['Al Qadisiyah', ['Qadisiyah', 'Al Qadsiyah'], 24.7850, 46.7600],
            ['An Nahdah', ['Nahdah', 'Al Nahda'], 24.7350, 46.8250],
            ['Al Manar', ['Manar'], 24.6950, 46.8200],
            ['As Salam', ['Salam', 'Al Salam'], 24.7250, 46.8380],
            ['Al Naseem', ['Naseem', 'An Naseem', 'Al Naseem'], 24.7150, 46.8230],
            ['Al Naseem Al Gharbi', ['Naseem West', 'Al Naseem West'], 24.7150, 46.8100],
            ['Al Naseem Al Sharqi', ['Naseem East', 'Al Naseem East'], 24.7180, 46.8380],
            ['Al Rayyan', ['Rayyan', 'Ar Rayyan'], 24.7000, 46.7900],
            ['Al Rawabi', ['Rawabi', 'Ar Rawabi'], 24.7050, 46.8250],
            ['Al Rimayah', ['Rimayah', 'Ar Rimayah'], 24.6900, 46.8500],
            ['An Nazim', ['Nazim', 'Al Nazeem', 'An Nadheem'], 24.7300, 46.8500],
            ['Al Yarmouk', ['Yarmouk', 'Al Yarmuk'], 24.7600, 46.8100],
            ['Ishbiliyah', ['Ishbiliya', 'Eshbiliyah', 'Ishbilia'], 24.8050, 46.7950],
            ['Al Khaleej', ['Khaleej', 'Al Khalij'], 24.7500, 46.8200],
            ['Al Maizilah', ['Maizilah', 'Al Muaizilah'], 24.7600, 46.8500],
            ['Al Rimal', ['Rimal', 'Ar Rimal'], 24.8200, 46.8400],
            ['Al Janadriyah', ['Janadriyah', 'Jenadriyah'], 24.8000, 46.9100],
            ['Al Nadwah', ['Nuduwah', 'An Nadwah', 'Al Nadwa'], 24.7900, 46.8800],
            ['Al Bayan', ['Bayan'], 24.8000, 46.8900],
            ['Al Wasam', ['Wasam', 'Al Wisam'], 24.7700, 46.8700],
            ['Al Marjan', ['Marjan'], 24.8200, 46.8800],
            ['Al Sahab', ['Sahab', 'As Sahab'], 24.8100, 46.8600],
            ['Al Mashriq', ['Mashriq', 'Al Mashreq'], 24.7800, 46.8900],
            ['Al Nujbah', ['Nujbah', 'An Nujbah'], 24.8300, 46.9000],
            ['Al Fursan', ['Fursan'], 24.8200, 46.9200],
            ['Al Ula', ['Ula', 'Al Ola'], 24.8100, 46.9300],
            ['Al Zahir', ['Zahir', 'Az Zahir'], 24.7900, 46.9200],
            ['At Tazamun', ['Tazamun', 'Al Tazamon'], 24.7800, 46.9100],
            ['Ash Shula', ['Shula', 'Ash Shoola'], 24.7700, 46.9000],
            ['Ar Raiyah', ['Raiyah', 'Ar Rayah'], 24.8300, 46.8700],
            ['Az Zuhoor', ['Zuhoor', 'Az Zuhur'], 24.7600, 46.8800],
            ['Ar Risalah', ['Risalah', 'Ar Resalah'], 24.7500, 46.8700],
            ['Al Majd', ['Majd'], 24.8400, 46.8900],
            ['Ad Danah', ['Danah', 'Ad Dana'], 24.8300, 46.9300],
            ['Ar Rahab', ['Rahab', 'Ar Rehab'], 24.8000, 46.9400],

            // ==============================
            // SOUTH RIYADH
            // ==============================

            ['Al Aziziyah', ['Aziziyah', 'Al Azizia', 'Azizia'], 24.5856, 46.7731],
            ['Ad Dar Al Baida', ['Dar Al Baida', 'Dar Al Beida', 'Dar Albaida'], 24.5668, 46.7903],
            ['Al Misfat', ['Misfat', 'Al Misfat District'], 24.5200, 46.7300],
            ['Taybah', ['Tayba', 'Taibah'], 24.5550, 46.7000],
            ['Al Masani', ['Masani', 'Al Masane', "Al Masani'"], 24.5750, 46.7600],
            ['Al Mansurah', ['Mansurah', 'Mansoura', 'Al Mansoorah'], 24.5850, 46.7750],
            ['Al Mansuriyah', ['Mansuriyah', 'Al Mansoriyah'], 24.5700, 46.7450],
            ['Ash Shifa', ['Shifa', 'Al Shifa'], 24.5600, 46.6900],
            ['Badr', ['Badr District'], 24.5720, 46.7160],
            ['Al Marwah', ['Marwah', 'Al Marwa'], 24.5450, 46.7050],
            ['Okaz', ['Ukaz', 'Al Okaz', 'Ukkaz'], 24.5800, 46.7000],
            ['Ahad', ['Uhud', 'Ohod', 'Ahad District'], 24.5700, 46.7350],
            ['Al Areed', ['Arayiz', 'Al Arayiz', 'Areed'], 24.5500, 46.7000],
            ['Al Uraidh', ['Uraidh', 'Oraid'], 24.6030, 46.5930],
            ['Dirab', ['Diriyah Road Dirab', 'Deerab'], 24.5380, 46.5990],
            ['Al Hazm', ['Hazm'], 24.5750, 46.6000],
            ['Al Urayja', ['Urayja', 'Oraija', 'Al Oraija'], 24.6070, 46.6760],
            ['Al Urayja Al Wusta', ['Urayja Al Wusta', 'Mid Urayja'], 24.6100, 46.6600],
            ['Al Urayja Al Gharbiyah', ['Urayja West', 'Urayja Al Gharbi'], 24.6120, 46.6400],
            ['Shubra', ['Shobra', 'Shubrah'], 24.5970, 46.6850],
            ['Ad Darimiyah', ['Duraihimiyah', 'Dar Imiyah', 'Derihmiyah'], 24.6120, 46.6900],
            ['As Suwaidi', ['Suwaidi', 'Al Suwaidi', 'Sewaidi'], 24.5700, 46.6700],
            ['As Suwaidi Al Gharbi', ['Suwaidi West', 'Suwaidi Al Gharbi'], 24.5750, 46.6400],
            ['Al Sultanah', ['Sultanah', 'As Sultanah'], 24.5950, 46.6900],
            ['Tuwaiq', ['Tuwaiq District', 'Tuwaq'], 24.5650, 46.5950],
            ['Namar', ['Al Namar', 'Nimar', 'Nemar'], 24.5850, 46.5750],
            ['Zahrat Namar', ['Zahrah Namar', 'Zahra Namar'], 24.5650, 46.6000],
            ['Hijrat Laban', ['Hajrah Laban', 'Hejrat Laban'], 24.5950, 46.5600],
            ['Laban', ['Dharat Laban', 'Dhahrat Laban'], 24.6100, 46.5500],
            ['Al Mahdiyah', ['Mahdiyah', 'Al Mahdia'], 24.6600, 46.5200],

            // ==============================
            // WEST RIYADH
            // ==============================

            ['Ash Shumaisi', ['Shumaisi', 'Shemaysi', 'Al Shemaisi'], 24.6280, 46.6600],
            ['Al Hada', ['Hada', 'Al Hadaa'], 24.6050, 46.6500],
            ['Ash Sharqiyah', ['Sharqiyah', 'Al Sharqiyah'], 24.6200, 46.6800],
            ['Al Badiah', ['Badiah', 'Al Badeah'], 24.6000, 46.6400],
            ['Al Fakhiriyah', ['Fakhiriyah', 'Al Fakhriyah'], 24.6000, 46.6900],
            ['Al Rafiah', ['Rafiah', "Ar Rafi'ah"], 24.6500, 46.6500],
            ['Umm Al Hamam Al Gharbi', ['Umm Al Hamam West', 'Um Al Hamam West'], 24.6830, 46.6400],
            ['Umm Al Hamam Al Sharqi', ['Umm Al Hamam East', 'Um Al Hamam East'], 24.6800, 46.6550],
            ['Al Khuzama', ['Khuzama', 'Al Khuzama District'], 24.6900, 46.6100],

            // ==============================
            // SULAY / INDUSTRIAL AREAS
            // ==============================

            ['Sulay', ['As Sulay', 'Sulai', 'Al Sulay'], 24.6210, 46.8130],
            ['Al Jazirah', ['Jazirah', 'Al Jazira'], 24.5950, 46.8000],
            ['Al Fayha', ['Fayha', 'Al Faiha'], 24.6100, 46.7800],
            ['Al Saadah', ['Saadah', 'As Saadah'], 24.6300, 46.8200],
            ['Khashm Al Aan', ['Khashm Alan', 'Khashm Al An'], 24.5800, 46.8200],
            ['Al Mishaal', ['Mishaal', 'Al Mishael'], 24.6000, 46.8300],
            ['An Nur', ['Nur', 'Al Nour'], 24.5800, 46.8000],
            ['Ad Dafa', ['Dafa', 'Al Dafaa'], 24.6000, 46.7800],
            ['Al Iskan', ['Iskan', 'Al Eskan'], 24.6250, 46.8000],
            ['Al Manakh', ['Manakh', 'Al Mankh'], 24.6100, 46.8800],
            ['Sinaiyah Qadeem', ['Old Industrial Area', 'Al Sinaiyah Al Qadimah', 'Sanaiya Qadeem'], 24.6100, 46.7300],
            ['Sinaiyah Jadidah', ['New Industrial Area', 'Al Sinaiyah Al Jadidah', 'Sanaiya Jadeed'], 24.5850, 46.7900],
            ['Al Birriyah', ['Birriyah', 'Al Beriyah'], 24.5800, 46.8500],
            ['Heet', ['Hit', 'Al Heet'], 24.6200, 46.8600],

        ];

        foreach ($areas as [$name, $aliases, $lat, $lng]) {

            Area::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'city_id' => $city->id,
                    'name' => $name,
                    'aliases' => $aliases,
                    'lat' => $lat,
                    'lng' => $lng,
                    'is_active' => true,
                ],
            );

        }
    }
}