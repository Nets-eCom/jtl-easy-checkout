<?php
declare(strict_types=1);
namespace Plugin\s360_netseasy_shop5\lib;

/**
 * Description of IsoConverter
 *
 * @author stantsch
 */
class Converter
{

    private const ISO3 = ["AF" => "AFG", "AL" => "ALB", "DZ" => "DZA", "AS" => "ASM",
        "AD" => "AND", "AO" => "AGO", "AI" => "AIA", "AQ" => "ATA",
        "AG" => "ATG", "AR" => "ARG", "AM" => "ARM", "AW" => "ABW",
        "AU" => "AUS", "AT" => "AUT", "AZ" => "AZE", "BS" => "BHS",
        "BH" => "BHR", "BD" => "BGD", "BB" => "BRB", "BY" => "BLR",
        "BE" => "BEL", "BZ" => "BLZ", "BJ" => "BEN", "BM" => "BMU",
        "BT" => "BTN", "BO" => "BOL", "BQ" => "BES", "BA" => "BIH",
        "BW" => "BWA", "BV" => "BVT", "BR" => "BRA", "IO" => "IOT",
        "BN" => "BRN", "BG" => "BGR", "BF" => "BFA", "BI" => "BDI",
        "CV" => "CPV", "KH" => "KHM", "CM" => "CMR", "CA" => "CAN",
        "KY" => "CYM", "CF" => "CAF", "TD" => "TCD", "CL" => "CHL",
        "CN" => "CHN", "CX" => "CXR", "CC" => "CCK", "CO" => "COL",
        "KM" => "COM", "CD" => "COD", "CG" => "COG", "CK" => "COK",
        "CR" => "CRI", "HR" => "HRV", "CU" => "CUB", "CW" => "CUW",
        "CY" => "CYP", "CZ" => "CZE", "CI" => "CIV", "DK" => "DNK",
        "DJ" => "DJI", "DM" => "DMA", "DO" => "DOM", "EC" => "ECU",
        "EG" => "EGY", "SV" => "SLV", "GQ" => "GNQ", "ER" => "ERI",
        "EE" => "EST", "SZ" => "SWZ", "ET" => "ETH", "FK" => "FLK",
        "FO" => "FRO", "FJ" => "FJI", "FI" => "FIN", "FR" => "FRA",
        "GF" => "GUF", "PF" => "PYF", "TF" => "ATF", "GA" => "GAB",
        "GM" => "GMB", "GE" => "GEO", "DE" => "DEU", "GH" => "GHA",
        "GI" => "GIB", "GR" => "GRC", "GL" => "GRL", "GD" => "GRD",
        "GP" => "GLP", "GU" => "GUM", "GT" => "GTM", "GG" => "GGY",
        "GN" => "GIN", "GW" => "GNB", "GY" => "GUY", "HT" => "HTI",
        "HM" => "HMD", "VA" => "VAT", "HN" => "HND", "HK" => "HKG",
        "HU" => "HUN", "IS" => "ISL", "IN" => "IND", "ID" => "IDN",
        "IR" => "IRN", "IQ" => "IRQ", "IE" => "IRL", "IM" => "IMN",
        "IL" => "ISR", "IT" => "ITA", "JM" => "JAM", "JP" => "JPN",
        "JE" => "JEY", "JO" => "JOR", "KZ" => "KAZ", "KE" => "KEN",
        "KI" => "KIR", "KP" => "PRK", "KR" => "KOR", "KW" => "KWT",
        "KG" => "KGZ", "LA" => "LAO", "LV" => "LVA", "LB" => "LBN",
        "LS" => "LSO", "LR" => "LBR", "LY" => "LBY", "LI" => "LIE",
        "LT" => "LTU", "LU" => "LUX", "MO" => "MAC", "MG" => "MDG",
        "MW" => "MWI", "MY" => "MYS", "MV" => "MDV", "ML" => "MLI",
        "MT" => "MLT", "MH" => "MHL", "MQ" => "MTQ", "MR" => "MRT",
        "MU" => "MUS", "YT" => "MYT", "MX" => "MEX", "FM" => "FSM",
        "MD" => "MDA", "MC" => "MCO", "MN" => "MNG", "ME" => "MNE",
        "MS" => "MSR", "MA" => "MAR", "MZ" => "MOZ", "MM" => "MMR",
        "NA" => "NAM", "NR" => "NRU", "NP" => "NPL", "NL" => "NLD",
        "NC" => "NCL", "NZ" => "NZL", "NI" => "NIC", "NE" => "NER",
        "NG" => "NGA", "NU" => "NIU", "NF" => "NFK", "MP" => "MNP",
        "NO" => "NOR", "OM" => "OMN", "PK" => "PAK", "PW" => "PLW",
        "PS" => "PSE", "PA" => "PAN", "PG" => "PNG", "PY" => "PRY",
        "PE" => "PER", "PH" => "PHL", "PN" => "PCN", "PL" => "POL",
        "PT" => "PRT", "PR" => "PRI", "QA" => "QAT", "MK" => "MKD",
        "RO" => "ROU", "RU" => "RUS", "RW" => "RWA", "RE" => "REU",
        "BL" => "BLM", "SH" => "SHN", "KN" => "KNA", "LC" => "LCA",
        "MF" => "MAF", "PM" => "SPM", "VC" => "VCT", "WS" => "WSM",
        "SM" => "SMR", "ST" => "STP", "SA" => "SAU", "SN" => "SEN",
        "RS" => "SRB", "SC" => "SYC", "SL" => "SLE", "SG" => "SGP",
        "SX" => "SXM", "SK" => "SVK", "SI" => "SVN", "SB" => "SLB",
        "SO" => "SOM", "ZA" => "ZAF", "GS" => "SGS", "SS" => "SSD",
        "ES" => "ESP", "LK" => "LKA", "SD" => "SDN", "SR" => "SUR",
        "SJ" => "SJM", "SE" => "SWE", "CH" => "CHE", "SY" => "SYR",
        "TW" => "TWN", "TJ" => "TJK", "TZ" => "TZA", "TH" => "THA",
        "TL" => "TLS", "TG" => "TGO", "TK" => "TKL", "TO" => "TON",
        "TT" => "TTO", "TN" => "TUN", "TR" => "TUR", "TM" => "TKM",
        "TC" => "TCA", "TV" => "TUV", "UG" => "UGA", "UA" => "UKR",
        "AE" => "ARE", "GB" => "GBR", "UM" => "UMI", "US" => "USA",
        "UY" => "URY", "UZ" => "UZB", "VU" => "VUT", "VE" => "VEN",
        "VN" => "VNM", "VG" => "VGB", "VI" => "VIR", "WF" => "WLF",
        "EH" => "ESH", "YE" => "YEM", "ZM" => "ZMB", "ZW" => "ZWE",
        "AX" => "ALA"];
    private const PHONE_PREFIX = ["00441624", "00441534", "00441481", "001939",
        "001876", "001869", "001868", "001849", "001829", "001809", "001787",
        "001784", "001767", "001758", "001721", "001684", "001671", "001670",
        "001664", "001649", "001473", "001441", "001345", "001340", "001284",
        "001268", "001264", "001246", "001242", "00998", "00996", "00995",
        "00994", "00993", "00992", "00977", "00976", "00975", "00974", "00973",
        "00972", "00971", "00970", "00968", "00967", "00966", "00965", "00964",
        "00963", "00962", "00961", "00960", "00886", "00880", "00856", "00855",
        "00853", "00852", "00850", "00692", "00691", "00690", "00689", "00688",
        "00687", "00686", "00685", "00683", "00682", "00681", "00680", "00679",
        "00678", "00677", "00676", "00675", "00674", "00673", "00672", "00670",
        "00599", "00598", "00597", "00595", "00593", "00592", "00591", "00590",
        "00509", "00508", "00507", "00506", "00505", "00504", "00503", "00502",
        "00501", "00500", "00423", "00421", "00420", "00389", "00387", "00386",
        "00385", "00383", "00382", "00381", "00380", "00379", "00378", "00377",
        "00376", "00375", "00374", "00373", "00372", "00371", "00370", "00359",
        "00358", "00357", "00356", "00355", "00354", "00353", "00352", "00351",
        "00350", "00299", "00298", "00297", "00291", "00290", "00269", "00268",
        "00267", "00266", "00265", "00264", "00263", "00262", "00261", "00260",
        "00258", "00257", "00256", "00255", "00254", "00253", "00252", "00251",
        "00250", "00249", "00248", "00246", "00245", "00244", "00243", "00242",
        "00241", "00240", "00239", "00238", "00237", "00236", "00235", "00234",
        "00233", "00232", "00231", "00230", "00229", "00228", "00227", "00226",
        "00225", "00224", "00223", "00222", "00221", "00220", "00218", "00216",
        "00213", "00212", "00211", "0098", "0095", "0094", "0093", "0092",
        "0091", "0090", "0086", "0084", "0082", "0081", "0066", "0065", "0064",
        "0063", "0062", "0061", "0060", "0058", "0057", "0056", "0055", "0054",
        "0053", "0052", "0051", "0049", "0048", "0047", "0046", "0045", "0044",
        "0043", "0041", "0040", "0039", "0036", "0034", "0033", "0032", "0031",
        "0030", "0027", "0020", "007", "001"];

    private const PHONE_COUNTRY = ["AF"=>"93","AX"=>"358","AL"=>"355","DZ"=>"213",
        "AS"=>"1684","AD"=>"376","AO"=>"244","AI"=>"1264","AQ"=>"672","AG"=>"1268",
        "AR"=>"54","AM"=>"374","AW"=>"297","AU"=>"61","AT"=>"43","AZ"=>"994",
        "BS"=>"1242","BH"=>"973","BD"=>"880","BB"=>"1246","BY"=>"375","BE"=>"32",
        "BZ"=>"501","BJ"=>"229","BM"=>"1441","BT"=>"975","BO"=>"591","BQ"=>"599",
        "BA"=>"387","BW"=>"267","BV"=>"55","BR"=>"55","IO"=>"246","BN"=>"673",
        "BG"=>"359","BF"=>"226","BI"=>"257","KH"=>"855","CM"=>"237","CA"=>"1",
        "CV"=>"238","KY"=>"1345","CF"=>"236","TD"=>"235","CL"=>"56","CN"=>"86",
        "CX"=>"61","CC"=>"672","CO"=>"57","KM"=>"269","CG"=>"242","CD"=>"242",
        "CK"=>"682","CR"=>"506","CI"=>"225","HR"=>"385","CU"=>"53","CW"=>"599",
        "CY"=>"357","CZ"=>"420","DK"=>"45","DJ"=>"253","DM"=>"1767","DO"=>"1809",
        "EC"=>"593","EG"=>"20","SV"=>"503","GQ"=>"240","ER"=>"291","EE"=>"372",
        "ET"=>"251","FK"=>"500","FO"=>"298","FJ"=>"679","FI"=>"358","FR"=>"33",
        "GF"=>"594","PF"=>"689","TF"=>"262","GA"=>"241","GM"=>"220","GE"=>"995",
        "DE"=>"49","GH"=>"233","GI"=>"350","GR"=>"30","GL"=>"299","GD"=>"1473",
        "GP"=>"590","GU"=>"1671","GT"=>"502","GG"=>"44","GN"=>"224","GW"=>"245",
        "GY"=>"592","HT"=>"509","HM"=>"0","VA"=>"39","HN"=>"504","HK"=>"852",
        "HU"=>"36","IS"=>"354","IN"=>"91","ID"=>"62","IR"=>"98","IQ"=>"964",
        "IE"=>"353","IM"=>"44","IL"=>"972","IT"=>"39","JM"=>"1876","JP"=>"81",
        "JE"=>"44","JO"=>"962","KZ"=>"7","KE"=>"254","KI"=>"686","KP"=>"850",
        "KR"=>"82","XK"=>"381","KW"=>"965","KG"=>"996","LA"=>"856","LV"=>"371",
        "LB"=>"961","LS"=>"266","LR"=>"231","LY"=>"218","LI"=>"423","LT"=>"370",
        "LU"=>"352","MO"=>"853","MK"=>"389","MG"=>"261","MW"=>"265","MY"=>"60",
        "MV"=>"960","ML"=>"223","MT"=>"356","MH"=>"692","MQ"=>"596","MR"=>"222",
        "MU"=>"230","YT"=>"269","MX"=>"52","FM"=>"691","MD"=>"373","MC"=>"377",
        "MN"=>"976","ME"=>"382","MS"=>"1664","MA"=>"212","MZ"=>"258","MM"=>"95",
        "NA"=>"264","NR"=>"674","NP"=>"977","NL"=>"31","AN"=>"599","NC"=>"687",
        "NZ"=>"64","NI"=>"505","NE"=>"227","NG"=>"234","NU"=>"683","NF"=>"672",
        "MP"=>"1670","NO"=>"47","OM"=>"968","PK"=>"92","PW"=>"680","PS"=>"970",
        "PA"=>"507","PG"=>"675","PY"=>"595","PE"=>"51","PH"=>"63","PN"=>"64",
        "PL"=>"48","PT"=>"351","PR"=>"1787","QA"=>"974","RE"=>"262","RO"=>"40",
        "RU"=>"70","RW"=>"250","BL"=>"590","SH"=>"290","KN"=>"1869","LC"=>"1758",
        "MF"=>"590","PM"=>"508","VC"=>"1784","WS"=>"684","SM"=>"378","ST"=>"239",
        "SA"=>"966","SN"=>"221","RS"=>"381","CS"=>"381","SC"=>"248","SL"=>"232",
        "SG"=>"65","SX"=>"1","SK"=>"421","SI"=>"386","SB"=>"677","SO"=>"252",
        "ZA"=>"27","GS"=>"500","SS"=>"211","ES"=>"34","LK"=>"94","SD"=>"249",
        "SR"=>"597","SJ"=>"47","SZ"=>"268","SE"=>"46","CH"=>"41","SY"=>"963",
        "TW"=>"886","TJ"=>"992","TZ"=>"255","TH"=>"66","TL"=>"670","TG"=>"228",
        "TK"=>"690","TO"=>"676","TT"=>"1868","TN"=>"216","TR"=>"90","TM"=>"7370",
        "TC"=>"1649","TV"=>"688","UG"=>"256","UA"=>"380","AE"=>"971","GB"=>"44",
        "US"=>"1","UM"=>"1","UY"=>"598","UZ"=>"998","VU"=>"678","VE"=>"58",
        "VN"=>"84","VG"=>"1284","VI"=>"1340","WF"=>"681","EH"=>"212","YE"=>"967",
        "ZM"=>"260","ZW"=>"263",];

    /**
     * Retrieves the three-letter ISO code based on the provided two-letter ISO code.
     *
     * @param string $iso2 The two-letter ISO code of a country.
     *
     * @return string|false The three-letter ISO code corresponding to the input two-letter ISO code,
     *                      or false if the two-letter ISO code does not exist.
     */
    
    public static function getIso3($iso2): ?string
    {
        return self::ISO3[$iso2] ?? null;
    }

    /*
     * Splits
     */

    public static function splitPhoneNumber(string $phoneNumber): array 
    {
        // ersetze führendes + mit 00
        $phoneNumber = preg_replace('/^\+/', '00', $phoneNumber);
        // entferne alles was keine digits sind
        $phoneNumber = preg_replace('/\D/', '', $phoneNumber);
        // prüfe auf einen uns bekannten präfix
        $prefixMatch = null;
        preg_match('/^' . implode("|^", self::PHONE_PREFIX) . '/', $phoneNumber, $prefixMatch);
        $prefix = $prefixMatch[0] ?? '';
        if (!empty($prefix)) {
            // entferne gefundenen präfix aus der nummer
            $number = preg_replace('/^' . $prefix . '/', '', $phoneNumber);
            // ersetze führendes 00 wieder mit + im Präfix - WICHTIG: DIE netsEasy API DOKU IST FALSCH - Wenn eine 00 gesendet wird, wird der Fehler "Prefix is not in the correct format." gesendet.
            $prefix = preg_replace('/^00/', '+', $prefix);
        } else {
            // Nichts gefunden, dann nehmen wir die Nummer wie sie ist.
            $number = $phoneNumber;
        }
        // die lokale Nummer kann per Definition nicht mit 0 beginnen (wenn kein Prefix gefunden wurde)
        $number = ltrim($number, '0');
        return [$prefix, $number];
    }
    
    public static function getPhonePrefix($country): string 
    {
        if(!array_key_exists($country, self::PHONE_COUNTRY)) {
            return '';
        }
        return "+" . self::PHONE_COUNTRY[$country];
    }
}
