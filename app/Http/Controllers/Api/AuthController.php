<?php

namespace App\Http\Controllers\Api;


use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function login(Request $request)
    {

        $request->validate([
            'username' => 'required',
            'password' => 'required'
        ]);

        
        $adUser = $this->validateAgainstAD($request->username, $request->password);
       
        if (!is_array($adUser)) {
            return response()->json([
                'message' => 'Credenciales inválidas'
            ], 401);
        }

        $user = User::updateOrCreate(
            ['email' => $adUser['mail']],
            [
                'username' => $adUser['cn'],
                'name' => $adUser['cn'],
                'area' => $adUser['employeenumber'] ?? null,
                'is_active' => true
            ]
        );

        if (!$user->is_active) {
            return response()->json([
                'message' => 'Usuario desactivado'
            ], 403);
        }

        // 🔹 Generar token
        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token
        ]);
    }

    private function validateAgainstAD($ldapUsername, $ldapPassword)
    {
        try{

            $ldapconn = ldap_connect("ldap://192.168.1.10") or die("Could not connect to LDAP server.");
            ldap_set_option($ldapconn, LDAP_OPT_PROTOCOL_VERSION, 3);
            ldap_set_option($ldapconn, LDAP_OPT_REFERRALS, 0);

            $ldapbind = ldap_bind($ldapconn, $ldapUsername, $ldapPassword);

            $base_dn = "ou=Usuarios,dc=corp-imt,dc=com";
            $filter = "(userPrincipalName=" . ldap_escape($ldapUsername, "", LDAP_ESCAPE_FILTER) . ")";
            $attributes = [
                "cn","sn","title","physicaldeliveryofficename","telephonenumber",
                "department","company","employeenumber","objectguid","userprincipalname",
                "dn","mail","displayname"
            ];
            
            $search = ldap_search($ldapconn, $base_dn, $filter, $attributes);
        
            if ($search) {
               
                $entries = ldap_get_entries($ldapconn, $search);
                $dataAD = self::simplifyLdapEntries($entries);
                return $dataAD[0];
            }

        } catch (\Exception $e) {
            Log::error('Error en login LDAP: ' . $e->getMessage());
            return $e->getMessage();
        }

        return $ldapbind;

            return [
                'username' => 'admin',
                'name' => 'Administrador',
                'email' => 'admin@empresa.com',
                'area' => 'TI'
            ];

        return false;
    }

    function simplifyLdapEntries(array $entries): array
    {
        $result = [];
        if (isset($entries['count']) && $entries['count'] > 0) {
            for ($i = 0; $i < $entries['count']; $i++) {
                $entry = $entries[$i];
                $cleanedEntry = [];
                foreach ($entry as $key => $value) {
                    if (is_numeric($key)) {
                        continue; // Ignorar claves numéricas
                    }
                    if (is_array($value) && isset($value['count']) && $value['count'] > 0) {
                        // Extraer solo los valores del atributo
                        $cleanedEntry[$key] = $value[0]; // Tomar el primer valor
                    } elseif (!is_array($value)) {
                        $cleanedEntry[$key] = $value; // Si es un valor único
                    }
                }
                $result[] = $cleanedEntry;
            }
        }
        return $result;
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json([
            'message' => 'Logout exitoso'
        ]);
    }
}