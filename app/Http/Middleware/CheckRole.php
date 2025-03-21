namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!$request->user()) {
            return redirect()->route('login');
        }

        // Super admin has access to everything
        if ($request->user()->can('super-admin')) {
            return $next($request);
        }

        // Check if user has any of the required roles
        foreach ($roles as $role) {
            if ($request->user()->can($role)) {
                return $next($request);
            }
        }

        // If user doesn't have any required role
        if ($request->expectsJson()) {
            return response()->json([
                'error' => 'Unauthorized. Insufficient permissions.',
                'required_roles' => $roles
            ], 403);
        }

        return redirect()->route('dashboard')->with('error', 'You do not have permission to access this resource.');
    }
} 