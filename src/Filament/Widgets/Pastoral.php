<?php

namespace Bishopm\Church\Filament\Widgets;

use Bishopm\Church\Models\Individual;
use Bishopm\Church\Models\Pastoralnote;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Arr;

class Pastoral extends Widget
{
    protected static string $view = 'church::widgets.pastoral';

    public ?array $pastoraldata;

    public $tab;

    function mount() {
        $this->pastoraldata['notes']=Pastoralnote::with('pastor.individual')->where('pastoralnotable_type','household')->orWhere('pastoralnotable_type','individual')->orderBy('pastoraldate','DESC')->take(5)->get();
        $this->pastoraldata['individuals']=Individual::where('welcome_email',0)->orderBy('created_at','DESC')->take(5)->get();
        $this->pastoraldata['duplicates']=DB::table('individuals')->select('firstname','surname', DB::raw('COUNT(*) as `count`'))->groupBy('firstname', 'surname')->having('count', '>', 1)->get()->take(15);
        $this->pastoraldata['whatsapp']=setting('messages.welcome_whatsapp');
        $app=DB::table('individuals')->whereJsonLength('app->Admin->Login','>',0)->select('app->Admin->Login AS logindate','firstname','surname')->get();
        $monthago=date('Y-m-d',strtotime('-1 month'));
        $this->pastoraldata['appusers']=[];
        $this->pastoraldata['appusers']['thismonth']=0;
        $users=array();
        $appcount=1;
        foreach ($app as $appuser){
            if ($appuser->logindate > $monthago){
                $this->pastoraldata['appusers']['thismonth']++;
            }
            $users[strtotime($appuser->logindate)][]=$appuser;
            $appcount++;
        }
        $this->pastoraldata['appusers']['users']=Arr::flatten($users);
        $todaynum=date('w');
        $thisyr=date("Y");
        $mon=strval(date('m-d', strtotime("next Monday")));
        $tue=strval(date('m-d', strtotime("next Monday")+86400));
        $wed=strval(date('m-d', strtotime("next Monday")+172800));
        $thu=strval(date('m-d', strtotime("next Monday")+259200));
        $fri=strval(date('m-d', strtotime("next Monday")+345600));
        $sat=strval(date('m-d', strtotime("next Monday")+432000));
        $sun=strval(date('m-d', strtotime("next Monday")+518400));
        $msg="<b>Birthdays for next week: (starting <a style=\"color: blue; text-decoration: underline;\" href=\"" . route('birthdayweek', ['date' => $thisyr . "-" . $mon]) . "\">" . $thisyr . "-" . $mon . "</a>)</b><br>";
        $days=array($mon,$tue,$wed,$thu,$fri,$sat,$sun);
        $this->pastoraldata['today']=Individual::join('households', 'households.id', '=', 'individuals.household_id')->wherein(DB::raw('substr(birthdate, 6, 5)'), [date('m-d')])->whereNull('individuals.deleted_at')->select('individuals.firstname', 'individuals.surname', 'individuals.cellphone', 'households.homephone', 'households.householdcell', DB::raw('substr(birthdate, 6, 5) as bd'))->orderByRaw('bd')->get();
        $birthdays=Individual::join('households', 'households.id', '=', 'individuals.household_id')->wherein(DB::raw('substr(birthdate, 6, 5)'), $days)->whereNull('individuals.deleted_at')->select('individuals.firstname', 'individuals.surname', 'individuals.cellphone', 'households.homephone', 'households.householdcell', DB::raw('substr(birthdate, 6, 5) as bd'))->orderByRaw('bd')->get();
        $olddate="";
        foreach ($birthdays as $bday) {
            if ($olddate<>date("D d M", strtotime($thisyr . "-" . $bday->bd))){
                $msg=$msg . "<br><b>" . date("D d M", strtotime($thisyr . "-" . $bday->bd)) . "</b> " . $bday->firstname . " " . $bday->surname;
                $olddate=date("D d M", strtotime($thisyr . "-" . $bday->bd));
            } else {
                $msg=$msg . ", " . $bday->firstname . " " . $bday->surname;
            }
        }
        $this->pastoraldata['msg']=$msg;
    }

    public static function canView(): bool 
    { 
        $roles =auth()->user()->roles->toArray(); 
        $permitted = array('Office','Pastoral');
        foreach ($roles as $role){
            if ((in_array($role['name'],$permitted)) or (auth()->user()->isSuperAdmin())){
                return true;
            }
        }
        return false;
    }
}
