    </main>
    
    <footer class="footer">
        <div class="container">
            <p>Sistema de Gestión de Gimnasio - Arquitectura Cliente-Servidor con MVC</p>
            <p><small>CLIENTE: Navegador Web | SERVIDOR: PHP + PostgreSQL</small></p>
            <?php
            // Evidencia de los dos nodos: IP del SERVIDOR que atendió y del CLIENTE que pidió
            $serverNodeIp = $_SERVER['SERVER_ADDR'] ?? 'desconocida';
            $clientNodeIp = $_SERVER['REMOTE_ADDR'] ?? 'desconocida';
            ?>
            <p class="node-info"><small>
                Nodo SERVIDOR: <?php echo htmlspecialchars($serverNodeIp); ?> |
                Petición recibida desde: <?php echo htmlspecialchars($clientNodeIp); ?>
            </small></p>
        </div>
    </footer>
    
    <script src="/assets/js/main.js"></script>
</body>
</html>




